

    <!-- Navigation -->
        <?php
    echo "<p style='margin:30px;'>  ".$_SESSION['user']['username']."</p>";

        echo $_SESSION['user']['slug'];

        echo $this->getBaseUrl();
?>
                    <pre><?php //print_r($Router::getRoutes()); ?></pre>

    <?php 
   // echo isset($_SESSION['user']) && isset($_SESSION['email_confirmed']) && ($_SESSION['email_confirmed'] === 1 ) ?'cest okay':'email non valide';
    
    
    //include INCLUDES.'footer.php' ;?>

   <?php include INCLUDES.'vendor-js-file.php' ;?> 
    <!-- Custom JS -->
    <script src="assets/js/home.js"></script>



























