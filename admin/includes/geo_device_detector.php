<?php
/**
 * Classe pour la géolocalisation et la détection de dispositif
 */

class GeoDeviceDetector {
    
    /**
     * Obtenir les informations de géolocalisation à partir de l'IP
     */
    public static function getGeoInfo($ip) {
        // Ignorer les IPs locales
        if ($ip === '127.0.0.1' || $ip === '::1' || strpos($ip, '192.168.') === 0 || strpos($ip, '10.') === 0 || strpos($ip, '172.') === 0) {
            return [
                'city' => 'Local',
                'country' => 'Local',
                'country_code' => 'LOC'
            ];
        }

        // Essayer plusieurs services de géolocalisation
        $services = [
            'http://ip-api.com/json/' . $ip . '?fields=status,message,country,countryCode,city,query',
            'http://api.ipstack.com/' . $ip . '?access_key=YOUR_API_KEY&fields=country_code,country_name,city',
            'https://ipinfo.io/' . $ip . '/json?token=YOUR_TOKEN'
        ];

        foreach ($services as $url) {
            try {
                $context = stream_context_create([
                    'http' => [
                        'timeout' => 3,
                        'method' => 'GET',
                        'header' => 'User-Agent: Congo-Afrique/1.0'
                    ]
                ]);

                $response = @file_get_contents($url, false, $context);

                if ($response !== false) {
                    $data = json_decode($response, true);

                    if ($data) {
                        // Traitement selon le service utilisé
                        if (isset($data['status']) && $data['status'] === 'success') {
                            // ip-api.com
                            return [
                                'city' => $data['city'] ?? 'Inconnue',
                                'country' => $data['country'] ?? 'Inconnu',
                                'country_code' => $data['countryCode'] ?? 'XX'
                            ];
                        } elseif (isset($data['country_code'])) {
                            // ipstack ou ipinfo
                            return [
                                'city' => $data['city'] ?? 'Inconnue',
                                'country' => $data['country_name'] ?? $data['country'] ?? 'Inconnu',
                                'country_code' => $data['country_code'] ?? 'XX'
                            ];
                        }
                    }
                }

            } catch (Exception $e) {
                error_log("Erreur avec un service de géolocalisation : " . $e->getMessage());
                continue;
            }
        }

        // Si tous les services échouent, essayer la géolocalisation basée sur l'IP
        return self::getGeoInfoFromIP($ip);
    }

    /**
     * Géolocalisation alternative basée sur les plages d'IP connues
     */
    private static function getGeoInfoFromIP($ip) {
        // Convertir l'IP en nombre pour les comparaisons
        $ipLong = ip2long($ip);

        // Plages IP africaines communes (exemples)
        $africanRanges = [
            ['start' => '41.0.0.0', 'end' => '41.255.255.255', 'country' => 'Égypte', 'code' => 'EG'],
            ['start' => '196.0.0.0', 'end' => '196.255.255.255', 'country' => 'Afrique du Sud', 'code' => 'ZA'],
            ['start' => '197.0.0.0', 'end' => '197.255.255.255', 'country' => 'Maroc', 'code' => 'MA'],
            ['start' => '213.0.0.0', 'end' => '213.255.255.255', 'country' => 'Algérie', 'code' => 'DZ'],
            ['start' => '154.0.0.0', 'end' => '154.255.255.255', 'country' => 'Congo', 'code' => 'CG'],
        ];

        foreach ($africanRanges as $range) {
            $startLong = ip2long($range['start']);
            $endLong = ip2long($range['end']);

            if ($ipLong >= $startLong && $ipLong <= $endLong) {
                return [
                    'city' => 'Ville inconnue',
                    'country' => $range['country'],
                    'country_code' => $range['code']
                ];
            }
        }

        // Plages européennes communes
        $europeanRanges = [
            ['start' => '185.0.0.0', 'end' => '185.255.255.255', 'country' => 'France', 'code' => 'FR'],
            ['start' => '194.0.0.0', 'end' => '194.255.255.255', 'country' => 'Belgique', 'code' => 'BE'],
            ['start' => '212.0.0.0', 'end' => '212.255.255.255', 'country' => 'Espagne', 'code' => 'ES'],
        ];

        foreach ($europeanRanges as $range) {
            $startLong = ip2long($range['start']);
            $endLong = ip2long($range['end']);

            if ($ipLong >= $startLong && $ipLong <= $endLong) {
                return [
                    'city' => 'Ville inconnue',
                    'country' => $range['country'],
                    'country_code' => $range['code']
                ];
            }
        }

        return self::getDefaultGeoInfo();
    }
    
    /**
     * Informations par défaut en cas d'erreur
     */
    private static function getDefaultGeoInfo() {
        return [
            'city' => 'Inconnue',
            'country' => 'Inconnu',
            'country_code' => 'XX'
        ];
    }
    
    /**
     * Détecter le type de dispositif et le navigateur (version améliorée)
     */
    public static function getDeviceInfo($userAgent) {
        $deviceInfo = [
            'device_type' => 'desktop',
            'device_brand' => 'Unknown',
            'device_model' => 'Unknown',
            'browser' => 'Unknown',
            'browser_version' => 'Unknown',
            'os' => 'Unknown',
            'os_version' => 'Unknown',
            'architecture' => 'Unknown',
            'engine' => 'Unknown',
            'is_mobile' => false
        ];
        
        $ua = strtolower($userAgent);
        
        // Détection du type de dispositif
        if (strpos($ua, 'mobile') !== false || strpos($ua, 'android') !== false || strpos($ua, 'iphone') !== false) {
            $deviceInfo['device_type'] = 'mobile';
            $deviceInfo['is_mobile'] = true;
        } elseif (strpos($ua, 'tablet') !== false || strpos($ua, 'ipad') !== false) {
            $deviceInfo['device_type'] = 'tablet';
            $deviceInfo['is_mobile'] = true;
        }
        
        // Détection de la marque et du modèle
        if (strpos($ua, 'iphone') !== false) {
            $deviceInfo['device_brand'] = 'Apple';
            $deviceInfo['device_model'] = 'iPhone';
            // Extraire le modèle spécifique si possible
            if (preg_match('/iphone(\d+)/', $ua, $matches)) {
                $deviceInfo['device_model'] = 'iPhone ' . $matches[1];
            }
        } elseif (strpos($ua, 'ipad') !== false) {
            $deviceInfo['device_brand'] = 'Apple';
            $deviceInfo['device_model'] = 'iPad';
        } elseif (strpos($ua, 'macintosh') !== false) {
            $deviceInfo['device_brand'] = 'Apple';
            $deviceInfo['device_model'] = 'Mac';
        } elseif (strpos($ua, 'samsung') !== false) {
            $deviceInfo['device_brand'] = 'Samsung';
            // Extraire le modèle Samsung
            if (preg_match('/sm-([a-z0-9]+)/', $ua, $matches)) {
                $deviceInfo['device_model'] = 'Galaxy ' . strtoupper($matches[1]);
            }
        } elseif (strpos($ua, 'huawei') !== false) {
            $deviceInfo['device_brand'] = 'Huawei';
        } elseif (strpos($ua, 'xiaomi') !== false) {
            $deviceInfo['device_brand'] = 'Xiaomi';
        } elseif (strpos($ua, 'google') !== false) {
            $deviceInfo['device_brand'] = 'Google';
        } elseif (strpos($ua, 'windows') !== false) {
            $deviceInfo['device_brand'] = 'Microsoft';
        }
        
        // Détection du navigateur et version (ordre important : du plus spécifique au plus général)
        if (preg_match('/edg\/([0-9.]+)/', $ua, $matches)) {
            $deviceInfo['browser'] = 'Edge';
            $deviceInfo['browser_version'] = $matches[1];
            $deviceInfo['engine'] = 'Blink';
        } elseif (preg_match('/opera|opr\/([0-9.]+)/', $ua, $matches)) {
            $deviceInfo['browser'] = 'Opera';
            $deviceInfo['browser_version'] = $matches[1] ?? 'Unknown';
            $deviceInfo['engine'] = 'Blink';
        } elseif (preg_match('/chrome\/([0-9.]+)/', $ua, $matches) && strpos($ua, 'edg') === false) {
            $deviceInfo['browser'] = 'Chrome';
            $deviceInfo['browser_version'] = $matches[1];
            $deviceInfo['engine'] = 'Blink';
        } elseif (preg_match('/firefox\/([0-9.]+)/', $ua, $matches)) {
            $deviceInfo['browser'] = 'Firefox';
            $deviceInfo['browser_version'] = $matches[1];
            $deviceInfo['engine'] = 'Gecko';
        } elseif (preg_match('/safari\/([0-9.]+)/', $ua, $matches) && strpos($ua, 'chrome') === false) {
            $deviceInfo['browser'] = 'Safari';
            $deviceInfo['browser_version'] = $matches[1];
            $deviceInfo['engine'] = 'WebKit';
        } elseif (strpos($ua, 'msie') !== false || strpos($ua, 'trident') !== false) {
            $deviceInfo['browser'] = 'Internet Explorer';
            if (preg_match('/msie ([0-9.]+)/', $ua, $matches) || preg_match('/rv:([0-9.]+)/', $ua, $matches)) {
                $deviceInfo['browser_version'] = $matches[1];
            }
            $deviceInfo['engine'] = 'Trident';
        } elseif (strpos($ua, 'vivaldi') !== false) {
            $deviceInfo['browser'] = 'Vivaldi';
            if (preg_match('/vivaldi\/([0-9.]+)/', $ua, $matches)) {
                $deviceInfo['browser_version'] = $matches[1];
            }
            $deviceInfo['engine'] = 'Blink';
        } elseif (strpos($ua, 'brave') !== false) {
            $deviceInfo['browser'] = 'Brave';
            $deviceInfo['engine'] = 'Blink';
        } elseif (strpos($ua, 'yandex') !== false) {
            $deviceInfo['browser'] = 'Yandex';
            $deviceInfo['engine'] = 'Blink';
        }
        
        // Détection de l'OS et version (ordre important pour éviter les conflits)
        if (preg_match('/android ([0-9.]+)/', $ua, $matches)) {
            $deviceInfo['os'] = 'Android';
            $deviceInfo['os_version'] = $matches[1];
        } elseif (preg_match('/(?:iphone|ipad) os ([0-9_]+)/', $ua, $matches)) {
            $deviceInfo['os'] = 'iOS';
            $deviceInfo['os_version'] = str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/mac os x ([0-9_]+)/', $ua, $matches)) {
            $deviceInfo['os'] = 'macOS';
            $deviceInfo['os_version'] = str_replace('_', '.', $matches[1]);
        } elseif (preg_match('/windows nt ([0-9.]+)/', $ua, $matches)) {
            $deviceInfo['os'] = 'Windows';
            $version = $matches[1];
            switch($version) {
                case '10.0':
                case '10.1': $deviceInfo['os_version'] = '10/11'; break;
                case '6.3': $deviceInfo['os_version'] = '8.1'; break;
                case '6.2': $deviceInfo['os_version'] = '8'; break;
                case '6.1': $deviceInfo['os_version'] = '7'; break;
                case '6.0': $deviceInfo['os_version'] = 'Vista'; break;
                case '5.2': $deviceInfo['os_version'] = 'XP x64'; break;
                case '5.1': $deviceInfo['os_version'] = 'XP'; break;
                case '5.0': $deviceInfo['os_version'] = '2000'; break;
                default: $deviceInfo['os_version'] = $version;
            }
        } elseif (strpos($ua, 'windows phone') !== false) {
            $deviceInfo['os'] = 'Windows Phone';
            if (preg_match('/windows phone ([0-9.]+)/', $ua, $matches)) {
                $deviceInfo['os_version'] = $matches[1];
            }
        } elseif (strpos($ua, 'linux') !== false) {
            $deviceInfo['os'] = 'Linux';
            // Détection de distributions spécifiques
            if (strpos($ua, 'ubuntu') !== false) {
                $deviceInfo['os'] = 'Ubuntu Linux';
            } elseif (strpos($ua, 'fedora') !== false) {
                $deviceInfo['os'] = 'Fedora Linux';
            } elseif (strpos($ua, 'centos') !== false) {
                $deviceInfo['os'] = 'CentOS Linux';
            } elseif (strpos($ua, 'debian') !== false) {
                $deviceInfo['os'] = 'Debian Linux';
            }
        } elseif (strpos($ua, 'cros') !== false) {
            $deviceInfo['os'] = 'Chrome OS';
        } elseif (strpos($ua, 'blackberry') !== false) {
            $deviceInfo['os'] = 'BlackBerry OS';
        } elseif (strpos($ua, 'symbian') !== false) {
            $deviceInfo['os'] = 'Symbian OS';
        } elseif (strpos($ua, 'webos') !== false) {
            $deviceInfo['os'] = 'webOS';
        } elseif (strpos($ua, 'tizen') !== false) {
            $deviceInfo['os'] = 'Tizen';
        }
        
        // Détection de l'architecture
        if (strpos($ua, 'x64') !== false || strpos($ua, 'amd64') !== false) {
            $deviceInfo['architecture'] = 'x64';
        } elseif (strpos($ua, 'x86') !== false) {
            $deviceInfo['architecture'] = 'x86';
        } elseif (strpos($ua, 'arm') !== false) {
            $deviceInfo['architecture'] = 'ARM';
        }
        
        return $deviceInfo;
    }
    
    /**
     * Obtenir toutes les informations (géolocalisation + dispositif)
     */
    public static function getAllInfo($ip, $userAgent) {
        $geoInfo = self::getGeoInfo($ip);
        $deviceInfo = self::getDeviceInfo($userAgent);
        
        return array_merge($geoInfo, $deviceInfo);
    }
}
?>
