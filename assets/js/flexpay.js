// Configuration d'Axios
const flexpayAPI = axios.create({
    baseURL: 'http://ip:port/api/rest/v1',
    timeout: 30000,
    headers: {
        'Content-Type': 'application/json'
    }
});

// Intercepteur pour ajouter le token d'autorisation
flexpayAPI.interceptors.request.use(config => {
    const token = document.querySelector('meta[name="flexpay-token"]')?.content;
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

// Intercepteur pour gérer les erreurs
flexpayAPI.interceptors.response.use(
    response => response,
    error => {
        console.error('Erreur FlexPay:', error);
        if (error.response) {
            // Erreur avec réponse du serveur
            console.error('Données de réponse:', error.response.data);
            console.error('Statut:', error.response.status);
        } else if (error.request) {
            // Erreur sans réponse du serveur
            console.error('Pas de réponse reçue');
        } else {
            // Erreur lors de la configuration de la requête
            console.error('Erreur de configuration:', error.message);
        }
        return Promise.reject(error);
    }
);

// Fonction pour créer un paiement
async function createPayment(data) {
    try {
        console.log('📤 Données envoyées à FlexPay:', data);

        const response = await flexpayAPI.post('/paymentService', {
            merchant: data.merchant, // Code marchand FlexPay (ex: CEPAS)
            type: data.type || '1', // 1: mobile money, 2: carte bancaire
            reference: data.reference, // Référence de la transaction
            phone: data.phone, // Numéro de téléphone du client (ex: 243891234567)
            amount: data.amount, // Montant de la transaction
            currency: data.currency, // CDF ou USD
            callbackUrl: data.callbackUrl, // URL de callback
            returnUrl: data.returnUrl // URL de retour
        });

        console.log('📥 Réponse brute de FlexPay:', response.data);

        // Vérifier la réponse
        if (response.data.code === '0') {
            // Transaction réussie
            return {
                success: true,
                data: {
                    reference: response.data.reference,
                    provider_reference: response.data.provider_reference,
                    orderNumber: response.data.orderNumber,
                    amount: response.data.amount,
                    amountCustomer: response.data.amountCustomer,
                    phone: response.data.phone,
                    currency: response.data.currency,
                    createdAt: response.data.createdAt,
                    channel: response.data.channel
                }
            };
        } else {
            throw new Error(response.data.message || "Erreur lors de la création du paiement");
        }
    } catch (error) {
        console.error('❌ Erreur lors de la création du paiement:', error);
        return {
            success: false,
            message: error.message
        };
    }
}

// Fonction pour construire l'URL de paiement
function constructPaymentUrl(responseData, requestData) {
    try {
        // Vérifier si nous avons un orderNumber dans la réponse
        const orderNumber = responseData.orderNumber || requestData.orderNumber;
        if (!orderNumber) {
            console.error('❌ Pas de orderNumber disponible pour construire l\'URL');
            return null;
        }

        // Construire l'URL de paiement avec le bon format
        const baseUrl = 'https://vpos.flexpaie.com/pay';
        const encodedOrderNumber = btoa(orderNumber); // Encoder en base64
        const paymentUrl = `${baseUrl}/${encodedOrderNumber}`;
        console.log('🔧 URL construite:', paymentUrl);
        return paymentUrl;
    } catch (error) {
        console.error('❌ Erreur lors de la construction de l\'URL:', error);
        return null;
    }
}

// Fonction pour trouver l'URL de paiement dans la réponse
function findPaymentUrl(data) {
    console.log('🔍 Recherche de l\'URL dans la réponse:', data);

    const possibleKeys = [
        'payment_url',
        'url',
        'paymentUrl',
        'redirectUrl',
        'redirect_url',
        'checkout_url',
        'checkoutUrl',
        'pay_url',
        'paymentUrl',
        'checkoutUrl'
    ];

    // Chercher dans les clés principales
    for (const key of possibleKeys) {
        if (data[key] && typeof data[key] === 'string') {
            console.log('✅ URL trouvée sous la clé:', key);
            return data[key];
        }
    }

    // Chercher dans le sous-objet data
    if (data.data && typeof data.data === 'object') {
        console.log('🔍 Recherche dans le sous-objet data');
        for (const key of possibleKeys) {
            if (data.data[key] && typeof data.data[key] === 'string') {
                console.log('✅ URL trouvée dans data[' + key + ']');
                return data.data[key];
            }
        }
    }

    // Chercher récursivement dans toute la structure
    console.log('🔍 Recherche récursive dans la structure');
    return searchForUrl(data, possibleKeys);
}

// Fonction récursive pour chercher l'URL
function searchForUrl(obj, possibleKeys) {
    if (!obj || typeof obj !== 'object') return null;

    for (const key in obj) {
        if (possibleKeys.includes(key) && typeof obj[key] === 'string') {
            console.log('✅ URL trouvée dans la structure sous la clé:', key);
            return obj[key];
        }
        if (typeof obj[key] === 'object') {
            const result = searchForUrl(obj[key], possibleKeys);
            if (result) {
                console.log('✅ URL trouvée dans la structure');
                return result;
            }
        }
    }

    console.log('❌ Aucune URL trouvée dans la structure');
    return null;
}

// Fonction pour vérifier le statut du paiement
async function checkPaymentStatus(orderNumber) {
    try {
        console.log('🔍 Vérification du statut pour orderNumber:', orderNumber);
        const response = await flexpayAPI.get(`/paymentStatus/${orderNumber}`);
        console.log('📥 Réponse du statut:', response.data);
        
        // Vérifier le code de réponse
        if (response.data.code === '0') {
            return {
                success: true,
                status: 'completed',
                data: {
                    reference: response.data.reference,
                    provider_reference: response.data.provider_reference,
                    orderNumber: response.data.orderNumber,
                    amount: response.data.amount,
                    amountCustomer: response.data.amountCustomer,
                    phone: response.data.phone,
                    currency: response.data.currency,
                    createdAt: response.data.createdAt,
                    channel: response.data.channel
                }
            };
        } else {
            return {
                success: false,
                status: 'failed',
                message: response.data.message
            };
        }
    } catch (error) {
        console.error('❌ Erreur lors de la vérification du statut:', error);
        return {
            success: false,
            message: error.message
        };
    }
}

// Fonction pour vérifier périodiquement le statut du paiement
function startPaymentStatusCheck(orderNumber, onSuccess, onError, interval = 5000, maxAttempts = 60) {
    let attempts = 0;
    const checkInterval = setInterval(async () => {
        try {
            attempts++;
            console.log(`🔍 Vérification du statut (tentative ${attempts}/${maxAttempts})`);

            const status = await checkPaymentStatus(orderNumber);
            
            if (status.success && status.status === 'completed') {
                clearInterval(checkInterval);
                console.log('✅ Paiement confirmé');
                onSuccess(status);
            } else if (status.status === 'failed') {
                clearInterval(checkInterval);
                console.error('❌ Paiement échoué');
                onError(status);
            } else if (attempts >= maxAttempts) {
                clearInterval(checkInterval);
                console.error('❌ Délai d\'attente dépassé');
                onError({ message: 'Délai d\'attente dépassé' });
            }
        } catch (error) {
            console.error('❌ Erreur lors de la vérification:', error);
            if (attempts >= maxAttempts) {
                clearInterval(checkInterval);
                onError(error);
            }
        }
    }, interval);

    // Retourner une fonction pour arrêter la vérification
    return () => clearInterval(checkInterval);
}

// Fonction pour gérer l'accès au PDF
function handlePdfAccess(orderNumber, pdfContainer) {
    const checkStatus = startPaymentStatusCheck(
        orderNumber,
        (status) => {
            // Paiement réussi
            console.log('✅ Accès au PDF accordé');
            if (pdfContainer) {
                pdfContainer.style.display = 'block';
                // Recharger la page pour mettre à jour l'état
                window.location.reload();
            }
        },
        (error) => {
            // Erreur ou échec du paiement
            console.error('❌ Erreur d\'accès au PDF:', error);
            if (pdfContainer) {
                pdfContainer.innerHTML = `
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        Erreur lors de la vérification du paiement. Veuillez réessayer.
                    </div>
                `;
            }
        }
    );

    // Arrêter la vérification si l'utilisateur quitte la page
    window.addEventListener('beforeunload', checkStatus);
}

// Exporter les fonctions
window.FlexPay = {
    createPayment,
    checkPaymentStatus,
    startPaymentStatusCheck,
    handlePdfAccess
}; 