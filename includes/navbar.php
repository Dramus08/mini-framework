 <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top">
        <div class="container">
            <a class="navbar-brand" href="<?=$Router::route('index');?>">
                <span>IIC</span>oding
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="#">Accueil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="#">À propos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Services</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Projets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Portfolio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Tarifs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#">Contact</a>
                    </li>
                </ul>

                <?php if($this->isAuthenticated()): ?>
                    <?php if($this->isAdmin()): ?>
                    <a href="<?=$Router::route('dashboard_admin');?>" class="btn btn-secondary ms-1">Dashboard</a>
                        <?php endif ; ?>
                    <a href="<?=$Router::route('logout');?>" class="btn btn-warning ms-1">Deconnecte</a>
                <?php else : ?>
                    <a href="<?=$Router::route('login');?>" class="btn btn-success ms-1">se connecter</a>
                <?php endif ; ?>
            </div>
        </div>
    </nav>