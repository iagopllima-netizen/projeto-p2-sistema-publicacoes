<?php
require_once __DIR__ . '/classe_pessoa.php';

// A classe Convidado herda nome e email da classe Pessoa.
class Convidado extends Pessoa {
    public $tipo;
    public $instituicao;

    public function __construct($nome, $email, $tipo) {
        parent::__construct($nome, $email);
        $this->tipo = $tipo;
    }

    public function definir_instituicao($instituicao) {
        $this->instituicao = $instituicao;
    }
}
?>