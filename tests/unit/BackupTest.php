<?php

declare(strict_types=1);

use App\Libraries\Backup;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Backup file handling that does not need a database: statement splitting, safe file names, the DFMS check and pruning.
 *
 * @internal
 */
final class BackupTest extends CIUnitTestCase
{
    public function testSplitSqlKeepsSemicolonsInsideStringsAndSkipsComments(): void
    {
        $sql = "-- header comment\n"
            . "/*!40101 SET NAMES utf8mb4 */;\n"
            . "SET FOREIGN_KEY_CHECKS=0;\n"
            . "# hash comment\n"
            . "INSERT INTO `notes` (`body`) VALUES ('a; b'),('it\\'s; fine'),(\"x;y\");\n"
            . "CREATE TABLE `t;1` (`id` int);\n"
            . 'SELECT 1';

        $this->assertSame([
            'SET FOREIGN_KEY_CHECKS=0',
            "INSERT INTO `notes` (`body`) VALUES ('a; b'),('it\\'s; fine'),(\"x;y\")",
            'CREATE TABLE `t;1` (`id` int)',
            'SELECT 1',
        ], Backup::splitSql($sql));
    }

    public function testPathRejectsUnsafeNames(): void
    {
        foreach (['../.env', '..\\x.sql', '.hidden.sql', 'a/b.sql', 'backup.txt', 'x.sql.php', ''] as $name) {
            $this->assertNull(Backup::path($name), $name);
        }
        $this->assertNull(Backup::path('does_not_exist_' . bin2hex(random_bytes(4)) . '.sql'));
    }

    public function testUploadNameIsSafe(): void
    {
        $name = Backup::uploadName('../../My Farm backup (final).sql');

        $this->assertMatchesRegularExpression(Backup::FILE_PATTERN, $name);
        $this->assertStringStartsWith('uploaded_', $name);
        $this->assertStringNotContainsString('..', $name);
    }

    public function testRecognisesDfmsBackups(): void
    {
        $dfms  = tempnam(sys_get_temp_dir(), 'bk');
        $other = tempnam(sys_get_temp_dir(), 'bk');
        file_put_contents($dfms, "CREATE TABLE `users` (\n`id` int);\nCREATE TABLE `farms` (`id` int);\nCREATE TABLE roles (`id` int);\n");
        file_put_contents($other, "CREATE TABLE `posts` (`id` int);\n");

        try {
            $this->assertTrue(Backup::isDfmsBackup($dfms));
            $this->assertFalse(Backup::isDfmsBackup($other));
        } finally {
            unlink($dfms);
            unlink($other);
        }
    }

    public function testPruneKeepsTheNewestFilesOfOnePrefix(): void
    {
        $prefix = 'unittest_' . bin2hex(random_bytes(3));
        $dir    = Backup::dir();
        $names  = [];
        foreach (['2026-01-01', '2026-01-02', '2026-01-03'] as $day) {
            $names[] = $prefix . '_' . $day . '_00-00-00.sql';
            touch($dir . end($names));
        }

        try {
            $this->assertSame(1, Backup::prune($prefix, 2));
            $this->assertFileDoesNotExist($dir . $names[0]);
            $this->assertFileExists($dir . $names[1]);
            $this->assertFileExists($dir . $names[2]);
        } finally {
            foreach ($names as $n) {
                @unlink($dir . $n);
            }
        }
    }

    public function testSizeLabel(): void
    {
        $this->assertSame('512 B', Backup::sizeLabel(512));
        $this->assertSame('1.5 KB', Backup::sizeLabel(1536));
        $this->assertSame('2.0 MB', Backup::sizeLabel(2 * 1024 * 1024));
    }
}
