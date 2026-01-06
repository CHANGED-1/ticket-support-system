<?php
class Ticket {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Create new ticket
     */
    public function create($data) {
        // Generate unique ticket number
        $ticketNumber = $this->generateTicketNumber();
        
        $sql = "INSERT INTO tickets (ticket_number, user_id, category_id, subject, description, priority, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $this->db->query($sql, [
            $ticketNumber,
            $data['user_id'],
            $data['category_id'],
            $data['subject'],
            $data['description'],
            $data['priority'] ?? PRIORITY_MEDIUM,
            STATUS_OPEN
        ]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Generate unique ticket number
     */
    private function generateTicketNumber() {
        $year = date('Y');
        $random = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        return "IT-{$year}-{$random}";
    }
    
    /**
     * Get ticket by ID
     */
    public function getById($id) {
        $sql = "SELECT t.*, 
                       u.full_name as user_name, u.email as user_email, u.department as user_department,
                       c.name as category_name,
                       a.full_name as assigned_name, a.email as assigned_email
                FROM tickets t
                LEFT JOIN users u ON t.user_id = u.id
                LEFT JOIN categories c ON t.category_id = c.id
                LEFT JOIN users a ON t.assigned_to = a.id
                WHERE t.id = ?";
        
        $stmt = $this->db->query($sql, [$id]);
        return $stmt->fetch();
    }
    
    /**
     * Get all tickets with filters
     */
    public function getAll($filters = []) {
        $sql = "SELECT t.id, t.ticket_number, t.subject, t.priority, t.status, t.created_at,
                       u.full_name as user_name, u.department,
                       c.name as category_name,
                       a.full_name as assigned_name
                FROM tickets t
                LEFT JOIN users u ON t.user_id = u.id
                LEFT JOIN categories c ON t.category_id = c.id
                LEFT JOIN users a ON t.assigned_to = a.id
                WHERE 1=1";
        
        $params = [];
        
        // Filter by status
        if (!empty($filters['status'])) {
            $sql .= " AND t.status = ?";
            $params[] = $filters['status'];
        }
        
        // Filter by priority
        if (!empty($filters['priority'])) {
            $sql .= " AND t.priority = ?";
            $params[] = $filters['priority'];
        }
        
        // Filter by category
        if (!empty($filters['category_id'])) {
            $sql .= " AND t.category_id = ?";
            $params[] = $filters['category_id'];
        }
        
        // Filter by assigned user
        if (!empty($filters['assigned_to'])) {
            $sql .= " AND t.assigned_to = ?";
            $params[] = $filters['assigned_to'];
        }
        
        // Filter by creator (for employees to see their own tickets)
        if (!empty($filters['user_id'])) {
            $sql .= " AND t.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        // Search
        if (!empty($filters['search'])) {
            $sql .= " AND (t.ticket_number LIKE ? OR t.subject LIKE ? OR t.description LIKE ?)";
            $searchTerm = "%{$filters['search']}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql .= " ORDER BY t.created_at DESC";
        
        // Pagination
        if (isset($filters['limit']) && isset($filters['offset'])) {
            $sql .= " LIMIT ? OFFSET ?";
            $params[] = (int)$filters['limit'];
            $params[] = (int)$filters['offset'];
        }
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Count tickets with filters
     */
    public function count($filters = []) {
        $sql = "SELECT COUNT(*) as total FROM tickets t WHERE 1=1";
        $params = [];
        
        if (!empty($filters['status'])) {
            $sql .= " AND t.status = ?";
            $params[] = $filters['status'];
        }
        
        if (!empty($filters['user_id'])) {
            $sql .= " AND t.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        $stmt = $this->db->query($sql, $params);
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    /**
     * Update ticket status
     */
    public function updateStatus($ticketId, $status) {
        $sql = "UPDATE tickets SET status = ?";
        $params = [$status];
        
        // Set resolved_at timestamp when resolving
        if ($status === STATUS_RESOLVED) {
            $sql .= ", resolved_at = NOW()";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $ticketId;
        
        return $this->db->query($sql, $params);
    }
    
    /**
     * Assign ticket to IT staff
     */
    public function assign($ticketId, $userId) {
        $sql = "UPDATE tickets SET assigned_to = ?, status = ? WHERE id = ?";
        return $this->db->query($sql, [$userId, STATUS_IN_PROGRESS, $ticketId]);
    }
    
    /**
     * Update ticket priority
     */
    public function updatePriority($ticketId, $priority) {
        $sql = "UPDATE tickets SET priority = ? WHERE id = ?";
        return $this->db->query($sql, [$priority, $ticketId]);
    }
    
    /**
     * Add comment to ticket
     */
    public function addComment($ticketId, $userId, $comment, $isInternal = false) {
        $sql = "INSERT INTO ticket_comments (ticket_id, user_id, comment, is_internal) 
                VALUES (?, ?, ?, ?)";
        
        return $this->db->query($sql, [$ticketId, $userId, $comment, $isInternal]);
    }
    
    /**
     * Get ticket comments
     */
    public function getComments($ticketId, $includeInternal = false) {
        $sql = "SELECT tc.*, u.full_name as user_name, u.role as user_role
                FROM ticket_comments tc
                LEFT JOIN users u ON tc.user_id = u.id
                WHERE tc.ticket_id = ?";
        
        $params = [$ticketId];
        
        if (!$includeInternal) {
            $sql .= " AND tc.is_internal = 0";
        }
        
        $sql .= " ORDER BY tc.created_at ASC";
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Get dashboard statistics
     */
    public function getStats($userId = null, $isITStaff = false) {
        $stats = [];
        
        if ($isITStaff) {
            // Stats for IT staff
            $sql = "SELECT 
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as open_tickets,
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as resolved_today,
                    SUM(CASE WHEN priority = ? THEN 1 ELSE 0 END) as urgent_tickets
                    FROM tickets
                    WHERE (status != ? OR DATE(updated_at) = CURDATE())";
            
            $stmt = $this->db->query($sql, [
                STATUS_OPEN, 
                STATUS_IN_PROGRESS, 
                STATUS_RESOLVED,
                PRIORITY_URGENT,
                STATUS_CLOSED
            ]);
        } else {
            // Stats for regular employee
            $sql = "SELECT 
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as open_tickets,
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as resolved,
                    COUNT(*) as total_tickets
                    FROM tickets
                    WHERE user_id = ?";
            
            $stmt = $this->db->query($sql, [
                STATUS_OPEN,
                STATUS_IN_PROGRESS,
                STATUS_RESOLVED,
                $userId
            ]);
        }
        
        return $stmt->fetch();
    }
}