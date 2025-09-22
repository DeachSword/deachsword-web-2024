<?php
include_once './lib/chatroom.php';

$RETURN_ERR = [
    'code' => 1,
    'error' => '未知chatId',
];
$RETURN_MSG = [
    'code' => 0,
    'message' => '',
];

if (isset($_GET['chatId'])) {
    $CHAT_ID = $_GET['chatId'];
    if (isset($_POST['act'])) {
        $MSG = $RETURN_MSG;

        $CR = new ChatRoom($CHAT_ID, @$_COOKIE['PHPSESSID']);
        if (!$CR->isVaild) {
            $MSG = $RETURN_ERR;
            $MSG['error'] = '無此房間(' . $CR->chatId . ')';
            echo json_encode($MSG);
            exit();
        }

        switch ($_POST['act']) {
            case 'test':
                $MSG['message'] = $_COOKIE['PHPSESSID'];
                break;
            case 'getMessage':
                $MSG['data'] = $CR->getAllMessage();
                break;
            case 'sendMessage':
                if ($CR->isLogin) {
                    if (!empty(@$_POST['data']) && mb_strlen($_POST['data']) <= 50) {
                        $MSG['data'] = $CR->sendMessage($_POST['data']);
                    } else {
                        $MSG = $RETURN_ERR;
                        $MSG['error'] = '字數需在50字以內';
                    }
                } else {
                    $MSG = $RETURN_ERR;
                    $MSG['error'] = '尚未登入';
                }
                break;
            case 'changeName':
                if ($CR->isLogin) {
                    if (!empty(@$_POST['data'])) {
                        $CR->changeName($_POST['data']);
                        $MSG['message'] = '成功';
                    } else {
                        $MSG = $RETURN_ERR;
                        $MSG['error'] = '無效名稱';
                    }
                } else {
                    $MSG = $RETURN_ERR;
                    $MSG['error'] = '尚未登入';
                }
                break;
            default:
                $MSG = $RETURN_ERR;
                $MSG['error'] = '無效請求';
                break;
        }
        echo json_encode($MSG);
    } else {
        $RETURN_ERR['error'] = '無效請求';
        echo json_encode($RETURN_ERR);
    }
} else {
    echo json_encode($RETURN_ERR);
}
