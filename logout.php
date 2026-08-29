<?php
/**
 * CaraneWebTest 登出
 */
require_once __DIR__ . '/config.php';

start_session();

// 清空会话
$_SESSION = [];
session_destroy();

redirect('index.php');
