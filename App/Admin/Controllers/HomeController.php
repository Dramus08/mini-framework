<?php
namespace App\Admin\Controllers;

use Core\Controller;
use Router\Router;
use App\Admin\Models\Auth;

class HomeController extends Controller
{
    protected ?string $layout = 'layout-home'; // layout par défaut

    public function index()
    {        
        $this->render('index', ['title' => 'Bienvenue sur mon mini framework','Router' => Router::class]);
    }

    public function home()
    {
        $this->requireMailConfirm();

        return $this->render('home', ['title' => 'Welcome ','Router' => Router::class]);
        //echo "JE home";
    }

    public function brouillon()
    {
        //$this->requireMailConfirm();
        $auth=new Auth();
        $user=$auth->find(29);

        echo $user->confirmation_token;
        //var_dump($auth);
        return $this->render('Brouillon',['title'=> 'Page brouillon','Router'=> Router::class,'baseUrl'=>$this->getBaseUrl()."auth/".$user->slug."/confirm-email?token=125dsds541fs5f8rge15dssdg8svds58e4",'user'=>$user]);
        //echo "je suis Brouillon";

    }
}
