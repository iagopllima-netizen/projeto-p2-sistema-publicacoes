// Classe da Divulgação, com Nome, Data e Local

<?php
class Divulgacao {
    public $nome;
    public $data;
    public $local;

// Função para criar o Objeto da Divulgação e seus termos

    public function __construct($nome, $data, $local) {
        $this->nome = $nome;
        $this->data = $data;
        $this->local = $local;
    }
}
?>
