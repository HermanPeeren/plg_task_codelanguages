<?php

declare(strict_types=1);

namespace Yepr\Plugin\Task\CodeLanguages\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yepr\Plugin\Task\CodeLanguages\Html\LanguageDetector;

final class LanguageDetectorTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function samples(): array
    {
        return [
            'shebang'               => ['bash', "#!/bin/bash\n\nphp installation/joomla.php install"],
            'command'               => ['bash', "\nphp joomla.php cache:clean\n"],
            'command by its path'   => ['bash', '/usr/local/bin/ea-php82 /home/me/cli/joomla.php cache:clean'],
            'shell by its path'     => ['bash', '/bin/bash -c "$(curl -fsSL https://example.com/install.sh)"'],
            'comment, then command' => ['bash', "# Install the tools\ncomposer install"],
            'root prompt'           => ['bash', '# emerge php'],
            'wsl'                   => ['powershell', 'wsl --install --no-distribution'],
            'cmdlet'                => ['powershell', 'New-Item -ItemType SymbolicLink -Path "C:\x"'],
            'php tag'               => ['php', "<div>\n<?php echo \$x; ?>\n</div>"],
            'php without tag'       => ['php', "\$db->updateObject('#__x', \$row, 'id');"],
            'php property'          => ['php', "public \$dbtype = 'mysqli';"],
            'php echo'              => ['php', "echo Text::_('X');"],
            'html'                  => ['markup', "... text ...\n<h2>Frogs</h2>\n... text ..."],
            'html over lines'       => ['markup', "<div class=\"x\">\n    <input\n        type=\"checkbox\""],
            'xml'                   => ['markup', "<metadata>\n    ...\n</metadata>"],
            'apache'                => ['apacheconf', "<IfModule mod_rewrite.c>\nRewriteEngine On\n</IfModule>"],
            'nginx'                 => ['nginx', "location ~ \\.php\$ {\n  fastcgi_index index.php;\n}"],
            'nginx setting'         => ['nginx', 'worker_processes 4;'],
            'sql'                   => ['sql', "SELECT `id` AS value\nFROM `#__x`"],
            'css'                   => ['css', "ul.items > li {\n  padding: 1rem;\n}"],
            'css variables'         => ['css', ":root {\n  --link-color: #1f7a3d;\n}"],
            'json'                  => ['json', '{"a": 1}'],
            'json part'             => ['json', "    // Disable suggestions\n    \"php.suggest.basic\": false,"],
            'yaml'                  => ['yaml', "services:\n  joomla:\n    ports:\n      - \"8080:80\""],
            'language file'         => ['ini', 'COM_EXAMPLE_TITLE="Titel"'],
            'php.ini'               => ['ini', "[XDebug]\n; xdebug-3.0.0\nxdebug.mode = debug"],
            'prose with ='          => ['none', "Files = 644\nDirectories = 755"],
            'prose with :'          => ['none', "SMTP Host:\nsmtp.example.com"],
            'list'                  => ['none', "House of Commons\n- Business\n- Culture"],
            'file name'             => ['none', 'docker-compose.yml'],
            'address'               => ['none', 'https://www.example.com/index.php?option=com_content&view=article'],
            'prose'                 => ['none', 'I imported articles directly in the database.'],
        ];
    }

    #[DataProvider('samples')]
    public function testRecognizes(string $language, string $code): void
    {
        self::assertSame($language, (new LanguageDetector())->detect($code)->language);
    }

    public function testUsesTheNamesOfTheTinyMceDialog(): void
    {
        self::assertSame('markup', LanguageDetector::canonical('HTML'));
        self::assertSame('bash', LanguageDetector::canonical('sh'));
        self::assertSame('none', LanguageDetector::canonical('text'));
        self::assertSame('nginx', LanguageDetector::canonical('nginx'));
    }
}
