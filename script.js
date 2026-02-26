// Função de Busca nas Modalidades
function filtrarModalidades() {
    // Pega o que o cara digitar na busca
    let input = document.getElementById('buscaModalidade');
    if (!input) return; // Só executa se estiver na página de modalidades

    // Deixa td em minúsculo pra n precisar de muita variação de busca
    let filtro = input.value.toLowerCase();
    let cards = document.getElementsByClassName('modalidade-card'); // Vai pegar tds os cards que tiver a class 'modalidade-card'

    for (let i = 0; i < cards.length; i++) {
        let titulo = cards[i].querySelector('.card-title').innerText.toLowerCase();
        if (titulo.includes(filtro)) {
            cards[i].parentElement.style.display = ""; // Mostra
        } else {
            cards[i].parentElement.style.display = "none"; // Esconde
        }
    }
}

// Máscaras e Validação (Adaptado do código da Camila pro bootstrap rodar dboas)
function mascaraCPF(campo) {
    // Remove letras e símbolos, só fica númerop (\d == TUDO Q N É NUMERO /g == frase toda)
    let valor = campo.value.replace(/\D/g, '');
    if (valor.length > 11) valor = valor.substring(0, 11);
    
    // Coloca os pontos automaticamente conforme a pessoa vai digitando
    // Exemplo: 123 1º ponto aq 456 2º ponto aq e 789 traço 10 
    // 123.456.789-10
    if (valor.length <= 11) {
        valor = valor.replace(/(\d{3})(\d)/, '$1.$2');
        valor = valor.replace(/(\d{3})(\d)/, '$1.$2');
        valor = valor.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    }
    campo.value = valor;
}

function mascaraTelefone(campo) {
    let valor = campo.value.replace(/\D/g, '');
    if (valor.length > 11) valor = valor.substring(0, 11);

    // Aq ele ajusta conforme vai sendo digitado (3 modos - 10 números, 6 números, 3 números)
    if (valor.length > 10) {
        valor = valor.replace(/^(\d\d)(\d{5})(\d{4}).*/, "($1) $2-$3"); // Pega o DDD e coloca entre (), os primeiros 5 números (inclui o 9), coloca um traço e pega os últimos 4 números
    } else if (valor.length > 5) {
        valor = valor.replace(/^(\d\d)(\d{4})(\d{0,4}).*/, "($1) $2-$3"); // Pega o DDD e coloca entre (), os primeiros 5 números (inclui o 9)
    } else if (valor.length > 2) {
        valor = valor.replace(/^(\d\d)(\d{0,5}).*/, "($1) $2"); // Pega o DDD, os primeiros números e separa no padrão DDD com ()...
    }

    //ex: 34912345678 vira (34) 91234-5678
    campo.value = valor;
}

// Validação usando Bootstrap
(function () {
  'use strict' // Modo estrito do JS (evita erros bobos)

  // Cata todos os forms com class '.needs-validation'
  var forms = document.querySelectorAll('.needs-validation')
  Array.prototype.slice.call(forms)
    .forEach(function (form) {
      form.addEventListener('submit', function (event) { //Funciona sempre que clicar no botão de enviar
        if (!form.checkValidity()) { // Verifica se ta td q é required ta preenchido
          event.preventDefault() 
          event.stopPropagation()
        }

        // Adiciona a classe visual que deixa as bordas verdes ou vermelhas se ta preenchido ou não
        form.classList.add('was-validated')
      }, false)
    })
})()