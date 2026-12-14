<?php

namespace Config;

use CodeIgniter\Config\BaseService;
use App\Services\AccountingService;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\FarmContextService;
use App\Services\LicenseService;
use App\Services\NotificationService;
use App\Services\PermissionService;
use App\Services\TokenService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    public static function authService(bool $getShared = true): AuthService
    {
        if ($getShared) {
            return static::getSharedInstance('authService');
        }

        return new AuthService();
    }

    public static function permissionService(bool $getShared = true): PermissionService
    {
        if ($getShared) {
            return static::getSharedInstance('permissionService');
        }

        return new PermissionService();
    }

    public static function farmContext(bool $getShared = true): FarmContextService
    {
        if ($getShared) {
            return static::getSharedInstance('farmContext');
        }

        return new FarmContextService();
    }

    public static function farmContextService(bool $getShared = true): FarmContextService
    {
        return static::farmContext($getShared);
    }

    public static function dashboardService(bool $getShared = true): \App\Services\DashboardService
    {
        if ($getShared) {
            return static::getSharedInstance('dashboardService');
        }

        return new \App\Services\DashboardService();
    }

    public static function auditService(bool $getShared = true): AuditService
    {
        if ($getShared) {
            return static::getSharedInstance('auditService');
        }

        return new AuditService();
    }

    public static function notificationService(bool $getShared = true): NotificationService
    {
        if ($getShared) {
            return static::getSharedInstance('notificationService');
        }

        return new NotificationService();
    }

    public static function accountingService(bool $getShared = true): AccountingService
    {
        if ($getShared) {
            return static::getSharedInstance('accountingService');
        }

        return new AccountingService();
    }

    public static function salesService(bool $getShared = true): \App\Services\SalesService
    {
        if ($getShared) {
            return static::getSharedInstance('salesService');
        }

        return new \App\Services\SalesService();
    }

    public static function inventoryService(bool $getShared = true): \App\Services\InventoryService
    {
        if ($getShared) {
            return static::getSharedInstance('inventoryService');
        }

        return new \App\Services\InventoryService();
    }

    public static function milkProductionService(bool $getShared = true): \App\Services\MilkProductionService
    {
        if ($getShared) {
            return static::getSharedInstance('milkProductionService');
        }

        return new \App\Services\MilkProductionService();
    }

    public static function milkCollectionService(bool $getShared = true): \App\Services\MilkCollectionService
    {
        if ($getShared) {
            return static::getSharedInstance('milkCollectionService');
        }

        return new \App\Services\MilkCollectionService();
    }

    public static function deliveryService(bool $getShared = true): \App\Services\DeliveryService
    {
        if ($getShared) {
            return static::getSharedInstance('deliveryService');
        }

        return new \App\Services\DeliveryService();
    }

    public static function feedService(bool $getShared = true): \App\Services\FeedService
    {
        if ($getShared) {
            return static::getSharedInstance('feedService');
        }

        return new \App\Services\FeedService();
    }

    public static function healthService(bool $getShared = true): \App\Services\HealthService
    {
        if ($getShared) {
            return static::getSharedInstance('healthService');
        }

        return new \App\Services\HealthService();
    }

    public static function farmSetupService(bool $getShared = true): \App\Services\FarmSetupService
    {
        if ($getShared) {
            return static::getSharedInstance('farmSetupService');
        }

        return new \App\Services\FarmSetupService();
    }

    public static function roleService(bool $getShared = true): \App\Services\RoleService
    {
        if ($getShared) {
            return static::getSharedInstance('roleService');
        }

        return new \App\Services\RoleService();
    }

    public static function userService(bool $getShared = true): \App\Services\UserService
    {
        if ($getShared) {
            return static::getSharedInstance('userService');
        }

        return new \App\Services\UserService();
    }

    public static function supplierPaymentService(bool $getShared = true): \App\Services\SupplierPaymentService
    {
        if ($getShared) {
            return static::getSharedInstance('supplierPaymentService');
        }

        return new \App\Services\SupplierPaymentService();
    }

    public static function payrollService(bool $getShared = true): \App\Services\PayrollService
    {
        if ($getShared) {
            return static::getSharedInstance('payrollService');
        }

        return new \App\Services\PayrollService();
    }

    public static function iotIngestionService(bool $getShared = true): \App\Services\IotIngestionService
    {
        if ($getShared) {
            return static::getSharedInstance('iotIngestionService');
        }

        return new \App\Services\IotIngestionService();
    }

    public static function farmReminderService(bool $getShared = true): \App\Services\FarmReminderService
    {
        if ($getShared) {
            return static::getSharedInstance('farmReminderService');
        }

        return new \App\Services\FarmReminderService();
    }

    public static function tokenService(bool $getShared = true): TokenService
    {
        if ($getShared) {
            return static::getSharedInstance('tokenService');
        }

        return new TokenService();
    }

    public static function licenseService(bool $getShared = true): LicenseService
    {
        if ($getShared) {
            return static::getSharedInstance('licenseService');
        }

        return new LicenseService();
    }
}
