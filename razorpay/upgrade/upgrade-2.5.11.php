<?php

if (!defined('_PS_VERSION_'))
{
    exit;
}

/**
 * Adds an index on razorpay_sales_order.rzp_order_id, which the order.paid
 * webhook now uses to find the cart for a Razorpay order.
 *
 * The index only speeds up that lookup; the module works without it. This
 * step therefore never fails: PrestaShop disables a module whose upgrade
 * step returns false, which would stop Razorpay checkout.
 *
 * @param Razorpay $module
 *
 * @return bool
 */
function upgrade_module_2_5_11($module)
{
    $db = Db::getInstance();
    $previousLockWaitTimeout = 0;

    try
    {
        $existing = $db->executeS("SHOW INDEX FROM `razorpay_sales_order` WHERE `Key_name` = 'rzp_order_id'");

        if (empty($existing) === false)
        {
            return true;
        }

        // Give up instead of queueing shop traffic if another transaction is
        // holding the table for more than 10 seconds.
        $previousLockWaitTimeout = (int) $db->getValue('SELECT @@SESSION.lock_wait_timeout');

        // Without the 10-second limit the ALTER could wait for the table for
        // as long as the server default (often a year), so skip it instead.
        if ($db->execute('SET SESSION lock_wait_timeout = 10') === false)
        {
            PrestaShopLogger::addLog('Razorpay upgrade 2.5.11: index rzp_order_id was not added because lock_wait_timeout could not be set: ' . $db->getMsgError(), 2);

            return true;
        }

        $added = $db->execute('ALTER TABLE `razorpay_sales_order` ADD INDEX `rzp_order_id` (`rzp_order_id`)');

        if ($added === false)
        {
            PrestaShopLogger::addLog('Razorpay upgrade 2.5.11: index rzp_order_id was not added: ' . $db->getMsgError(), 2);
        }
    }
    catch (Exception $e)
    {
        PrestaShopLogger::addLog('Razorpay upgrade 2.5.11: index rzp_order_id was not added: ' . $e->getMessage(), 2);
    }
    finally
    {
        // Restore the session setting for the rest of the admin request.
        if ($previousLockWaitTimeout > 0)
        {
            try
            {
                $db->execute('SET SESSION lock_wait_timeout = ' . $previousLockWaitTimeout);
            }
            catch (Exception $e)
            {
            }
        }
    }

    return true;
}
