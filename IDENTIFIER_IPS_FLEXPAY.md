# 🔍 Guide: Identifier les IPs FlexPay Automatiquement

**Date:** 18 janvier 2025  
**Statut:** Mode temporaire activé ✅

---

## 📋 Situation Actuelle

Vous ne pouvez pas contacter FlexPay maintenant pour obtenir leurs IPs officielles. **Pas de problème !** Le système est configuré pour fonctionner **sans les IPs** et les **identifier automatiquement**.

---

## ✅ Solution Temporaire Activée

### Mode de fonctionnement actuel:

1. ✅ **Vérification par signature uniquement** (sécurisé)
2. ✅ **Logging automatique de toutes les IPs** reçues
3. ✅ **Acceptation des callbacks** avec signature valide
4. ✅ **Identification automatique** des IPs FlexPay

**Le système fonctionne normalement** et collecte les IPs pour vous !

---

## 🔍 Comment Identifier les IPs FlexPay

### Méthode 1: Consulter le fichier dédié (RECOMMANDÉ)

```bash
# Consulter toutes les IPs loguées
cat logs/flexpay_ips.log

# Voir les dernières IPs
tail -20 logs/flexpay_ips.log

# Voir les IPs uniques
cat logs/flexpay_ips.log | grep "IP:" | cut -d'|' -f3 | sort -u
```

### Méthode 2: Consulter les logs de sécurité

```bash
# Chercher les callbacks dans les logs
grep "callback_ip_logged" logs/security.log

# Voir les dernières entrées
tail -50 logs/security.log | grep "callback_ip_logged"
```

### Méthode 3: Requête SQL directe (si vous avez accès)

```sql
-- Voir les IPs des callbacks récents
SELECT 
    flexpay_response,
    created_at,
    order_number
FROM article_purchases 
WHERE flexpay_response IS NOT NULL
ORDER BY created_at DESC
LIMIT 10;
```

---

## 📊 Format des Logs

### Fichier: `logs/flexpay_ips.log`

```
2025-01-18 14:30:25 | Order: CA00011234567890 | IP: 197.148.21.45 | Forwarded: 197.148.21.45
2025-01-18 14:35:12 | Order: CA00021234567891 | IP: 197.148.21.46 | Forwarded: 197.148.21.46
2025-01-18 15:20:33 | Order: CA00031234567892 | IP: 41.243.128.12 | Forwarded: 41.243.128.12
```

### Format JSON dans `logs/security.log`

```json
{
  "timestamp": "2025-01-18 14:30:25",
  "level": "INFO",
  "event": "callback_ip_logged",
  "ip": "197.148.21.45",
  "orderNumber": "CA00011234567890",
  "note": "IP loguée pour identification FlexPay"
}
```

---

## 🎯 Étapes pour Identifier les IPs

### Étape 1: Attendre quelques paiements réels

Laissez le système fonctionner normalement. Après **5-10 paiements réels**, vous aurez assez de données.

### Étape 2: Analyser les IPs

```bash
# Extraire toutes les IPs uniques
cat logs/flexpay_ips.log | grep "IP:" | awk -F'IP: ' '{print $2}' | awk '{print $1}' | sort -u > ips_flexpay.txt

# Voir le résultat
cat ips_flexpay.txt
```

### Étape 3: Identifier les plages IP

Les IPs FlexPay seront probablement dans des plages similaires:

```
197.148.21.45
197.148.21.46
197.148.21.47
→ Plage probable: 197.148.21.0/24
```

### Étape 4: Mettre à jour la configuration

Une fois les IPs identifiées, éditez `config/security_config.php`:

```php
define('FLEXPAY_ALLOWED_IPS', [
    '197.148.21.0/24',  // IPs FlexPay identifiées
    '41.243.128.0/24',  // Autre plage identifiée
    '127.0.0.1',        // Localhost
    '::1'               // Localhost IPv6
]);

// Passez en mode 'both' pour double sécurité
define('FLEXPAY_VERIFICATION_MODE', 'both');
```

---

## ⚙️ Configuration Actuelle

### Fichier: `config/security_config.php`

```php
// Mode temporaire activé
define('FLEXPAY_VERIFICATION_MODE', 'signature');  // Signature uniquement
define('LOG_ALL_CALLBACK_IPS', true);              // Logging activé
```

**Cela signifie:**
- ✅ Le système accepte les callbacks avec signature valide
- ✅ Toutes les IPs sont loguées automatiquement
- ✅ Vous pouvez identifier les IPs FlexPay plus tard
- ✅ Sécurité maintenue (signature HMAC)

---

## 🔒 Sécurité en Mode Temporaire

**Le système reste sécurisé** car:

1. ✅ **Signature HMAC vérifiée** - Seuls FlexPay peuvent générer la bonne signature
2. ✅ **Token secret requis** - Le token FlexPay est nécessaire
3. ✅ **Logs détaillés** - Toutes les tentatives sont tracées
4. ✅ **Rate limiting actif** - Protection contre abus

**Risque:** Très faible - La signature HMAC est une protection solide.

---

## 📅 Quand Mettre à Jour les IPs

### Option 1: Après identification automatique (RECOMMANDÉ)

1. Attendez **5-10 paiements réels**
2. Consultez `logs/flexpay_ips.log`
3. Identifiez les IPs récurrentes
4. Mettez à jour `config/security_config.php`
5. Passez en mode `'both'` (signature + IP)

### Option 2: Quand vous contactez FlexPay

1. Contactez FlexPay quand vous avez le temps
2. Demandez leurs IPs officielles
3. Mettez à jour `config/security_config.php`
4. Passez en mode `'both'`

---

## 🛠️ Script d'Analyse Automatique

Créez ce fichier pour analyser automatiquement les IPs:

```bash
# Créer le script
cat > admin/analyser_ips_flexpay.php << 'EOF'
<?php
$logFile = __DIR__ . '/../logs/flexpay_ips.log';

if (!file_exists($logFile)) {
    die("Fichier de log non trouvé: {$logFile}\n");
}

$lines = file($logFile);
$ips = [];

foreach ($lines as $line) {
    if (preg_match('/IP: (\d+\.\d+\.\d+\.\d+)/', $line, $matches)) {
        $ip = $matches[1];
        $ips[$ip] = ($ips[$ip] ?? 0) + 1;
    }
}

arsort($ips);

echo "=== IPs FlexPay Identifiées ===\n\n";
echo "IP\t\t\tOccurrences\n";
echo str_repeat("-", 40) . "\n";

foreach ($ips as $ip => $count) {
    printf("%-20s\t%d\n", $ip, $count);
}

echo "\n=== Recommandations ===\n";
echo "Ajoutez ces IPs dans config/security_config.php:\n\n";

$ranges = [];
foreach (array_keys($ips) as $ip) {
    $parts = explode('.', $ip);
    $range = $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.0/24';
    $ranges[$range] = true;
}

foreach (array_keys($ranges) as $range) {
    echo "  '{$range}',\n";
}
EOF

# Exécuter le script
php admin/analyser_ips_flexpay.php
```

---

## ✅ Checklist

- [x] Mode temporaire activé (signature uniquement)
- [x] Logging automatique des IPs activé
- [x] Système fonctionne normalement
- [ ] Attendre quelques paiements réels (5-10)
- [ ] Consulter `logs/flexpay_ips.log`
- [ ] Identifier les IPs FlexPay
- [ ] Mettre à jour `config/security_config.php`
- [ ] Passer en mode `'both'` (signature + IP)

---

## 🆘 En Cas de Problème

### Problème: Aucune IP dans les logs

**Solution:**
1. Vérifiez que `LOG_ALL_CALLBACK_IPS = true`
2. Vérifiez les permissions: `chmod 755 logs/`
3. Faites un paiement test et vérifiez les logs

### Problème: Trop d'IPs différentes

**Solution:**
1. Filtrez par date récente
2. Regardez seulement les IPs avec plusieurs occurrences
3. Les IPs FlexPay apparaîtront régulièrement

### Problème: Callbacks rejetés

**Solution:**
1. Vérifiez que `FLEXPAY_VERIFICATION_MODE = 'signature'`
2. Vérifiez que le token FlexPay est correct dans `.env`
3. Consultez `logs/security.log` pour les détails

---

## 📞 Support

Si vous avez besoin d'aide pour identifier les IPs:

1. Consultez les logs: `logs/flexpay_ips.log`
2. Utilisez le script d'analyse: `admin/analyser_ips_flexpay.php`
3. Contactez le support si nécessaire

---

## 🎉 Résumé

**Vous n'avez RIEN à faire maintenant !**

Le système:
- ✅ Fonctionne normalement
- ✅ Collecte les IPs automatiquement
- ✅ Reste sécurisé (signature HMAC)
- ✅ Vous permettra d'identifier les IPs plus tard

**Quand vous aurez le temps:**
1. Consultez les logs
2. Identifiez les IPs
3. Mettez à jour la config

**C'est tout !** 🎊







