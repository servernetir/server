<?php

namespace App\Services;

/** Immutable public artifacts on the main site. No network lookup during rendering. */
final class RemoteRelease
{
    public const VERSION = '1.4.9';
    public const DIRECTORY = 'downloads/servernet-remote-1.4.9/';
    public const PLATFORMS = ['windows', 'android', 'mac', 'ios'];
    public const ARTIFACTS = [
        'windows' => ['file' => 'servernet-remote-1.4.9-windows-x64.zip', 'size' => 32918528, 'sha256' => '17cd361f63b60c603f0d567818c37eeed6a75da827fabbb65debbd3aa5a38ee4'],
        'android' => ['file' => 'servernet-remote-1.4.9-arm64.apk', 'size' => 27064817, 'sha256' => 'b2185a12b6bf4bec019d2f92e729805abb35cd4d95fe1888c608f4d87825b8da'],
        'mac' => ['file' => 'servernet-remote-1.4.9-macos-arm64.dmg', 'size' => 26038401, 'sha256' => '0f82cdb1438b132b4d5c52210bb215194e4535faa21d63e80315c2207ab11b21'],
        'ios' => ['file' => 'servernet-remote-1.4.9-ios-unsigned.ipa', 'size' => 24860854, 'sha256' => '0d5952816e5ca6eb4042679abeb63eb5fabdd30649646c1dfc5585a5f44da3f2'],
    ];

    public function downloads(): array
    {
        $links = [];
        foreach (self::ARTIFACTS as $platform => $item) {
            $links[$platform] = $item + [
                'url' => url(self::DIRECTORY.$item['file']),
                'mib' => number_format($item['size'] / 1048576, 1),
            ];
        }

        return $links;
    }
}
