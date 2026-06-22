<div class="archive-search">
    <form method="GET" action="search.php">
        <div class="search-filters">
            <div class="form-group">
                <label>Période</label>
                <select name="year">
                    <?php for($i = date('Y'); $i >= 1960; $i--): ?>
                        <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Type de contenu</label>
                <select name="type">
                    <option value="article">Articles</option>
                    <option value="review">Revues</option>
                    <option value="thesis">Thèses</option>
                </select>
            </div>

            <div class="form-group">
                <label>Mots-clés</label>
                <input type="text" name="keywords">
            </div>
        </div>

        <button type="submit">Rechercher</button>
    </form>
</div> 