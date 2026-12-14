<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\Backup;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Administration › Backup & restore. Settings managers create, upload, download and delete backups;
 * only a Super Administrator restores one (type RESTORE to confirm; a safety backup is taken first).
 */
class BackupController extends BaseController
{
    public function index(): string
    {
        $this->requirePermission('settings.manage');

        return $this->render('admin/backups', [
            'files'       => Backup::files(),
            'isSuper'     => $this->permissions()->isSuperAdmin(),
            'uploadLimit' => self::uploadLimit(),
        ], lang('DFMS.backup.title'), lang('DFMS.backup.title'));
    }

    public function create(): RedirectResponse
    {
        $this->requirePermission('settings.manage');

        try {
            $name = Backup::write(Backup::MANUAL);
        } catch (Throwable $e) {
            log_message('error', 'Backup failed: ' . $e->getMessage());

            return $this->back(lang('DFMS.backup.failed', [$e->getMessage()]), 'danger');
        }

        $this->audit()->log('create', 'backup', null, null, ['file' => $name]);

        return $this->back(lang('DFMS.backup.created', [$name]));
    }

    public function upload(): RedirectResponse
    {
        $this->requirePermission('settings.manage');
        $file = $this->request->getFile('backup');

        if ($file === null || ! $file->isValid() || strtolower($file->getClientExtension()) !== 'sql') {
            return $this->back(lang('DFMS.backup.sql_only'), 'danger');
        }

        $name = Backup::uploadName($file->getClientName());
        $file->move(Backup::dir(), $name);

        $path = Backup::path($name);
        if ($path === null || ! Backup::isDfmsBackup($path)) {
            if ($path !== null) {
                @unlink($path);
            }

            return $this->back(lang('DFMS.backup.not_dfms'), 'danger');
        }

        $this->audit()->log('upload', 'backup', null, null, ['file' => $name]);

        return $this->back(lang('DFMS.backup.uploaded', [$name]));
    }

    public function download(string $file): ResponseInterface
    {
        $this->requirePermission('settings.manage');
        $path = $this->pathOr404($file);
        $this->audit()->log('download', 'backup', null, null, ['file' => $file]);

        return $this->response->download($path, null)->setFileName($file);
    }

    public function delete(string $file): RedirectResponse
    {
        $this->requirePermission('settings.manage');
        @unlink($this->pathOr404($file));
        $this->audit()->log('delete', 'backup', null, ['file' => $file], null);

        return $this->back(lang('DFMS.backup.deleted', [$file]));
    }

    public function restore(string $file): RedirectResponse
    {
        if (! $this->permissions()->isSuperAdmin()) {
            throw PageNotFoundException::forPageNotFound(lang('DFMS.forbidden'));
        }

        $path = $this->pathOr404($file);

        if (trim((string) $this->request->getPost('confirm')) !== 'RESTORE') {
            return $this->back(lang('DFMS.backup.type_restore'), 'danger');
        }

        if (! Backup::isDfmsBackup($path)) {
            return $this->back(lang('DFMS.backup.not_dfms'), 'danger');
        }

        try {
            $safety = Backup::write(Backup::SAFETY);
        } catch (Throwable $e) {
            return $this->back(lang('DFMS.backup.failed', [$e->getMessage()]), 'danger');
        }

        try {
            $count = Backup::restore($path);
        } catch (Throwable $e) {
            log_message('error', 'Restore of {file} failed: {msg}', ['file' => $file, 'msg' => $e->getMessage()]);

            return $this->back(lang('DFMS.backup.restore_failed', [$e->getMessage(), $safety]), 'danger');
        }

        cache()->clean();
        // The audit log itself was just replaced; record the restore in the restored data.
        $this->audit()->log('restore', 'backup', null, null, ['file' => $file, 'safety_backup' => $safety, 'statements' => $count]);

        return $this->back(lang('DFMS.backup.restored', [$file, $safety]));
    }

    private function pathOr404(string $file): string
    {
        $path = Backup::path($file);

        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $path;
    }

    private function back(string $message, string $type = 'success'): RedirectResponse
    {
        dfms_flash($message, $type);

        return redirect()->to(site_url('admin/backups'));
    }

    /** The largest upload PHP accepts here, in bytes. */
    public static function uploadLimit(): int
    {
        $bytes = static function (string $v): int {
            $v    = trim($v);
            $n    = (int) $v;
            $unit = strtolower(substr($v, -1));

            return match ($unit) {
                'g'     => $n * 1024 ** 3,
                'm'     => $n * 1024 ** 2,
                'k'     => $n * 1024,
                default => $n,
            };
        };

        $limits = array_filter([$bytes((string) ini_get('upload_max_filesize')), $bytes((string) ini_get('post_max_size'))]);

        return $limits === [] ? 0 : min($limits);
    }
}
