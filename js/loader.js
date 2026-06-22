document.addEventListener('DOMContentLoaded', function() {
    // Créer l'élément de chargement
    const loaderContainer = document.createElement('div');
    loaderContainer.className = 'loader-container';
    loaderContainer.innerHTML = `
        <img src="assets/images/Logo-officiel-blanc.png" alt="Congo-Afrique" class="loader-logo">
        <div class="loader"></div>
        <div class="loader-text">Chargement de la revue Congo-Afrique...</div>
    `;
    
    // Ajouter le loader au body
    document.body.appendChild(loaderContainer);
    
    // Variables pour le délai minimum
    const minDisplayTime = 2000; // 2 secondes minimum
    const startTime = Date.now();
    
    // Cacher le loader une fois que la page est chargée
    window.addEventListener('load', function() {
        const elapsedTime = Date.now() - startTime;
        const remainingTime = Math.max(0, minDisplayTime - elapsedTime);
        
        setTimeout(() => {
            loaderContainer.style.opacity = '0';
            setTimeout(() => {
                loaderContainer.style.display = 'none';
            }, 500);
        }, remainingTime);
    });
}); 