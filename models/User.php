<?php
namespace Models;

class User {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    public function create($username, $email, $password, $role = 'CASHIER') {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $this->db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $result = $stmt->execute([$username, $email, $hashedPassword, $role]);
            
            return $result ? $this->db->lastInsertId() : false;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public function findByUsername($username) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE username = ?");
            $stmt->execute([$username]);
            return $stmt->fetch();
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public function findByEmail($email) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            return $stmt->fetch();
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public function findById($id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public function update($id, $username, $email, $role, $password = null) {
        try {
            if ($password) {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $this->db->prepare("UPDATE users SET username = ?, email = ?, role = ?, password = ? WHERE id = ?");
                $result = $stmt->execute([$username, $email, $role, $hashedPassword, $id]);
            } else {
                $stmt = $this->db->prepare("UPDATE users SET username = ?, email = ?, role = ? WHERE id = ?");
                $result = $stmt->execute([$username, $email, $role, $id]);
            }
            
            return $result;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            return $stmt->execute([$id]);
        } catch (\Exception $e) {
            return false;
        }
    }
    
    public function getAll() {
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC");
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            return [];
        }
    }
    
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
}
