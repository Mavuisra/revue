# Documentation des Endpoints FlexPay - CEPAS

## 📋 Vue d'ensemble

FlexPay fournit **3 endpoints principaux** pour gérer les paiements dans l'environnement de production.

---

## 🔗 1. Host / Payment Service (Paiements Mobile Money)

**URL :** `https://backend.flexpay.cd/api/rest/v1/paymentService`

### Description
Endpoint principal pour créer des paiements via **Mobile Money** (MPESA, Airtel Money, Orange Money, etc.)

### Méthode HTTP
`POST`

### Headers requis
```
Authorization: {VOTRE_TOKEN_FLEXPAY}
Content-Type: application/json
```

### Corps de la requête (JSON)
```json
{
  "merchant": "VOTRE_MERCHANT_ID",
  "amount": 2.00,
  "currency": "USD",
  "phone": "+243900000000",
  "orderNumber": "CA0001123456789",
  "description": "Achat article scientifique #1234",
  "callbackUrl": "https://votredomaine.com/callback.php",
  "returnUrl": "https://votredomaine.com/paiement_success.php"
}
```

### Réponse de succès
```json
{
  "code": "0",
  "message": "Transaction créée avec succès",
  "orderNumber": "CA0001123456789",
  "payment_url": "https://payment.flexpay.cd/..."
}
```

### Utilisation dans le code
✅ **Utilisé dans :**
- `pages/article.php` → `createMobileMoneyPayment()`
- `api/pay.php` → `createPayment()`
- `src/services/FlexPayService.php`

---

## 💳 2. Carte Bancaire (Card Payment)

**URL :** `https://cardpayment.flexpay.cd/v1.1/pay`

### Description
Endpoint spécifique pour les paiements par **carte bancaire** (VISA, Mastercard, etc.)

### Méthode HTTP
`POST`

### Headers requis
```
Content-Type: application/json
```

### Corps de la requête (JSON)
```json
{
  "merchant": "VOTRE_MERCHANT_ID",
  "amount": 2.00,
  "currency": "USD",
  "reference": "CA0001123456789",
  "description": "Achat de l'article 1234",
  "callback_url": "https://votredomaine.com/callback.php?reference=CA0001123456789",
  "approve_url": "https://votredomaine.com/paiement_success.php?reference=CA0001123456789",
  "cancel_url": "https://votredomaine.com/paiement_cancel.php?reference=CA0001123456789",
  "decline_url": "https://votredomaine.com/paiement_decline.php?reference=CA0001123456789",
  "authorization": "VOTRE_TOKEN_FLEXPAY"
}
```

### Réponse de succès
```json
{
  "code": "0",
  "message": "Paiement initié",
  "payment_url": "https://cardpayment.flexpay.cd/checkout/..."
}
```

### Utilisation dans le code
✅ **Utilisé dans :**
- `pages/article.php` → `createCardPayment()`

---

## 🔍 3. Check Transaction (Vérification du statut)

**URL :** `https://backend.flexpay.cd/api/rest/v1/check/{orderNumber}`

### Description
Endpoint pour **vérifier le statut** d'une transaction existante en utilisant le `orderNumber`.

### Méthode HTTP
`GET`

### Headers requis
```
Authorization: {VOTRE_TOKEN_FLEXPAY}
Content-Type: application/json
```

### Exemple d'URL complète
```
https://backend.flexpay.cd/api/rest/v1/check/CA0001123456789
```

### Réponse de succès
```json
{
  "code": "0",
  "message": "Transaction trouvée",
  "transaction": {
    "orderNumber": "CA0001123456789",
    "status": "0",
    "statusText": "clos",
    "amount": 2.00,
    "amountMerchant": 2.00,
    "amountCustomer": 2.00,
    "currency": "USD",
    "phone": "+243900000000",
    "channel": "MPESA",
    "createdAt": "2025-01-15T10:30:00Z",
    "updatedAt": "2025-01-15T10:31:00Z"
  }
}
```

### Codes de statut
- `"0"` ou `0` = **Paiement réussi** (clos/capturé)
- `"1"` = En attente
- `"2"` = Échoué
- Autres = Transaction non trouvée ou erreur

### Utilisation dans le code
✅ **Utilisé dans :**
- `pages/article.php` → `checkTransactionStatus()`
- `admin/manage_users.php` → `FlexPaySyncHelper::checkTransactionStatus()`
- `admin/diagnostic_payments.php`

---

## ⚠️ Note importante sur la documentation FlexPay

Dans la documentation fournie, il y a une **faute de frappe** :
- ❌ Documentation dit : `.../check/orderNumer`
- ✅ **Correct** : `.../check/{orderNumber}` (avec "Number" et non "Numer")

Le code utilise déjà la bonne syntaxe : `https://backend.flexpay.cd/api/rest/v1/check/{orderNumber}`

---

## 📊 Résumé des différences

| Endpoint | Usage | Méthode | Authentification |
|----------|-------|---------|------------------|
| `paymentService` | Mobile Money | POST | Token dans Header |
| `cardpayment.flexpay.cd` | Carte bancaire | POST | Token dans Body |
| `check/{orderNumber}` | Vérification | GET | Token dans Header |

---

## ✅ Vérification de l'implémentation

Tous les endpoints sont **correctement implémentés** dans le code :

1. ✅ **Payment Service** : Utilisé pour Mobile Money
2. ✅ **Card Payment** : Utilisé pour les paiements par carte
3. ✅ **Check Transaction** : Utilisé pour vérifier les statuts

---

## 🔧 Configuration requise

Assurez-vous que ces variables d'environnement sont définies :

```env
FLEXPAY_MERCHANT_ID=votre_merchant_id
FLEXPAY_TOKEN=votre_token_autorisation
```

Ces valeurs sont utilisées automatiquement par le code.

---

## 📝 Exemple d'utilisation complète

### 1. Créer un paiement Mobile Money
```php
$flexpay = new FlexPayPayment($pdo, $article_id, $user_id);
$result = $flexpay->createMobileMoneyPayment();
// Retourne : payment_url, orderNumber
```

### 2. Créer un paiement par carte
```php
$flexpay = new FlexPayPayment($pdo, $article_id, $user_id);
$result = $flexpay->createCardPayment();
// Retourne : payment_url pour redirection
```

### 3. Vérifier le statut
```php
$flexpay = new FlexPayPayment($pdo, $article_id, $user_id);
$status = $flexpay->checkTransactionStatus($orderNumber);
// Retourne : transaction details avec status
```

---

## ❓ 4. Endpoint pour lister toutes les transactions

### ⚠️ **Réponse : Non disponible actuellement**

**Problème :** FlexPay ne fournit **pas d'endpoint API** pour récupérer directement toutes les transactions en une seule requête.

### Solutions actuelles

#### Option 1 : Vérification individuelle (actuelle)
Vous devez vérifier chaque transaction une par une avec l'endpoint `check/{orderNumber}` :

```php
// Pour chaque orderNumber dans votre base de données
foreach ($orderNumbers as $orderNumber) {
    $status = $flexpay->checkTransactionStatus($orderNumber);
    // Traiter le résultat
}
```

**Limitation :** 
- Nécessite de connaître tous les `orderNumber` à l'avance
- Requiert plusieurs appels API (un par transaction)
- Peut être lent pour un grand nombre de transactions

#### Option 2 : Portail client FlexPay
- Accéder au portail client FlexPay : https://dashboard.flexpay.cd
- Consulter la section "Transactions"
- Filtrer par date, statut, etc.
- **Limitation :** Interface web uniquement, pas d'accès API

#### Option 3 : Contacter FlexPay
Demander à FlexPay s'ils peuvent :
- Ajouter un endpoint `/transactions` ou `/transactions/list`
- Fournir un endpoint avec filtres (date, statut, merchant)
- Exporter les transactions via API

### Endpoints possibles à tester (non confirmés)

Si FlexPay a ajouté cette fonctionnalité, ces endpoints pourraient exister :

```
GET https://backend.flexpay.cd/api/rest/v1/transactions
GET https://backend.flexpay.cd/api/rest/v1/transactions/list
GET https://backend.flexpay.cd/api/rest/v1/transactions?merchant={MERCHANT_ID}
GET https://backend.flexpay.cd/api/rest/v1/transactions?merchant={MERCHANT_ID}&startDate={DATE}&endDate={DATE}
```

**Note :** Ces endpoints ne sont **pas documentés** et doivent être vérifiés avec FlexPay.

### Recommandation

1. **Court terme :** Continuer avec la vérification individuelle (`check/{orderNumber}`)
2. **Moyen terme :** Contacter FlexPay pour demander un endpoint de liste
3. **Long terme :** Implémenter une synchronisation périodique (cron job) qui vérifie toutes les transactions

---

## 📊 Comparaison des approches

| Méthode | Avantages | Inconvénients |
|---------|-----------|---------------|
| `check/{orderNumber}` | ✅ Simple, documenté | ❌ Un appel par transaction |
| Portail web | ✅ Interface complète | ❌ Pas d'accès API |
| Endpoint `/transactions` | ✅ Efficace, une seule requête | ❌ Non disponible actuellement |

---

**Date de mise à jour :** 2025-01-15
**Environnement :** Production
**Marchand :** CEPAS

