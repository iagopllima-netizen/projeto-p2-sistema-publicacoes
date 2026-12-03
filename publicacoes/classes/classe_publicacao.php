// Classe da Publicação, com Titulo, Nome e Data

<?php
class Publicacao {
    public $titulo;
    public $tipo;
    public $data;

// Função para criar o Objeto da Publicação e seus termos

    public function __construct($titulo, $tipo, $data) {
        $this->titulo = $titulo;
        $this->tipo = $tipo;
        $this->data = $data;
    }
}
?>
