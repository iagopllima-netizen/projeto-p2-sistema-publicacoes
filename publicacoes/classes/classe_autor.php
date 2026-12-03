<?php
require_once __DIR__ . '/classe_pessoa.php';

// A classe Autor herda nome e email da classe Pessoa.
class Autor extends Pessoa {
    public $tipo;

    public function __construct($nome, $email, $tipo) {
        parent::__construct($nome, $email);
        $this->tipo = $tipo;
    }
}
?>