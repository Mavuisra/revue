// Configuration commune pour toutes les pages
const siteConfig = {
    name: 'Congo-Afrique',
    logo: '/img/Logo-officiel.png',
    socialLinks: {
        facebook: '#',
        twitter: '#',
        linkedin: '#'
    }
};

// Mettre à jour la date et l'heure
function updateDateTime() {
    const now = new Date();
    const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
    const timeOptions = { hour: '2-digit', minute: '2-digit' };
    
    document.getElementById('current-date').textContent = now.toLocaleDateString('fr-FR', dateOptions);
    document.getElementById('current-time').textContent = now.toLocaleTimeString('fr-FR', timeOptions);
}

// Initialiser les éléments communs
document.addEventListener('DOMContentLoaded', function() {
    updateDateTime();
    setInterval(updateDateTime, 1000);
}); 