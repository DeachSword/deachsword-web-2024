<?php

class ChatRoom
{
    public $chatId;
    public $isVaild = false;
    public $db;
    public $users;
    public $userId;
    public $isLogin;

    public function __construct($chatId, $userId)
    {
        $this->chatId = $chatId;
        if (is_dir('./chatroom/' . $chatId)) {
            $this->isVaild = true;
            $this->db = new mysqli(getenv("GW_DATABASE_HOST"), getenv("GW_DATABASE_USERNAME"), getenv("GW_DATABASE_PWD"), getenv("GW_DATABASE_CHATROOM"));
            $this->db->set_charset("utf8");
            $this->users = $this->getAllUser();
            if (!empty($userId)) {
                $this->registerUser($userId);
            }

        }
    }

    public function getAllUser()
    {
        $ck = $this->db->query("select * from `users`");
        $rows = [];
        if ($ck->num_rows > 0) {
            while ($row = $ck->fetch_assoc()) {
                $rows[$row['id']] = $row;
            }
        }
        return $rows;
    }

    public function getAllMessage()
    {
        $ck = $this->db->query("select * from `messages` where chatId='{$this->chatId}'");
        $rows = [];
        if ($ck->num_rows > 0) {
            while ($row = $ck->fetch_assoc()) {
                $row['isMe'] = false;
                if ($row['sender'] == $this->userId) {
                    $row['isMe'] = true;
                }
                if (array_key_exists($row['sender'], $this->users)) {
                    $row['sender'] = $this->users[$row['sender']]['name'] ?? '匿名';
                } else {
                    $row['sender'] = '匿名';
                }
                $rows[] = $row;
            }
        }
        if (count($rows) > 15) {
            $rows2 = [];
            for ($i = 0; $i < (count($rows) - 15); $i++) {
                $this->db->query("DELETE FROM `messages` WHERE id={$rows[$i]['id']}");
            }
        }
        return $rows;
    }

    public function registerUser($userId)
    {
        if (!array_key_exists($userId, $this->users)) {
            $this->db->query("INSERT INTO `users` (id) VALUES('{$userId}')") or error_log($this->db->error);
        }

        $this->db->query("UPDATE `users` SET actTime='" . date("Y-m-d H:i:s") . "'  WHERE id='{$userId}'") or error_log($this->db->error);
        $this->SaveUserInfo();
        $this->userId = $userId;
        $this->isLogin = true;
    }

    public function getUserInfo($userId)
    {

    }

    public function changeName($name)
    {
        $this->db->query("UPDATE `users` SET name='{$name}', actTime='" . date("Y-m-d H:i:s") . "'  WHERE id='{$this->userId}'") or error_log($this->db->error);
        $this->SaveUserInfo();
    }

    public function sendMessage($text)
    {
        $this->db->query("INSERT INTO `messages` (chatId, message, sender) VALUES('{$this->chatId}', '{$text}', '{$this->userId}')") or error_log($this->db->error);
        return $this->getAllMessage();
    }

    public function SaveUserInfo()
    {
        $this->users = $this->getAllUser();
    }
}
