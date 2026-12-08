<?php
// About page

$page_title = 'About';

require_once __DIR__ . '/includes/header.php';
?>

<section class="about-page">

    <section class="about-hero">
        
        <span class="about-label">ABOUT CRUMBLY</span>

        <h1>A little inspiration for every kitchen.</h1>

        <p class="about-description">
            Crumbly is a recipe sharing platform where food lovers come together
            to discover, share and enjoy homemade recipes.
            From quick meals to special treats, find your next favorite dish
            or share your own culinary creations!
        </p>

    </section>        
    
    <section class="about-features">
        <h2>WHY CRUMBLY?</h2>
        <div class="about-cards">

           <div class="about-card">
               <h3>Discover Recipes</h3>
               <p>
                   Explore a variety of delicious recipes for any occasion.
               </p>    
            </div>  

            <div class="about-card">
                <h3>Share Your Creations</h3>
                <p>
                   Add your own recipes and inspire others.
                </p>
            </div>
            
            <div class="about-card">
                <h3>Cook Together</h3>
                <p>
                    Be part of a food-loving community.
                </p>
            </div>     
        </div>
    </section>    
    
    <section class="about-cta">
        <p>Let's make cooking more enjoyable — together!</p>
    </section>    
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
       




