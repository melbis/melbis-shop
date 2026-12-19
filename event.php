<?php
/***************************************************************************************************
 * @version 6.5.1.559 @ 2026-12-19
 * @copyright 2002-2026 Melbis
 * @link https://melbis.com
 * @author Dmytro Kasianov
 **************************************************************************************************/

// Melbis start
require 'units/melbis.php';

// Hooks: key, from state, to state, module, timeout, log
// MELBIS()->EventHook('kNewOrder', 'NEW', 'SENT', 'http://localhost/?mod=my_order_mail', 60, 'order_mail');

// Listen, at most 10 calls at once
MELBIS()->EventListen(10);


?>
