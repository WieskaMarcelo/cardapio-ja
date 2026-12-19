# Cardápio Já — captação de restaurantes parceiros

Landing page, formulário de cadastro com validação no navegador e no servidor, gravação em SQLite e área `/admin` com busca e exportação CSV.

**Stack:** PHP 8.3 puro (sem framework), SQLite (PDO), HTML/CSS/JavaScript sem bibliotecas.

## Como rodar

```bash
# precisa de PHP 8.1+ com pdo_sqlite e mbstring
ADMIN_PASSWORD=troque-esta-senha php -S localhost:8080 -t public
```

- Site: http://localhost:8080
- Admin: http://localhost:8080/admin.php
- O banco é criado sozinho em `data/cadastros.sqlite` (ou na pasta de `DATA_DIR`).
- Sem `ADMIN_PASSWORD` definida, o admin fica desativado (não existe senha padrão).

Com Docker: `docker build -t cardapio-ja . && docker run -p 8080:8080 -e ADMIN_PASSWORD=... -e TRUST_PROXY=1 cardapio-ja`

Variáveis: `ADMIN_PASSWORD` (obrigatória para o admin), `DATA_DIR` (pasta do banco), `TRUST_PROXY=1` (use atrás de proxy/HTTPS da hospedagem, para o limite por IP ver o IP real).

## Decisões

- **PHP puro e SQLite:** o escopo é pequeno; um framework traria mais arquivos do que valor. SQLite dispensa servidor de banco.
- **E-mail único no banco** (`UNIQUE`), com o e-mail em minúsculas. A duplicidade é tratada pelo erro da constraint, não por consulta antes de inserir, para não haver corrida entre dois envios simultâneos.
- **Validação nos dois lados:** o JavaScript só dá resposta rápida; o PHP repete todas as regras e é quem vale. O servidor devolve o erro por campo, e a tela mostra ao lado do campo.
- **WhatsApp:** máscara no navegador; no servidor, só dígitos, DDD de 11 a 99 e o 9 depois do DDD quando tem 11 dígitos. Guardo só os dígitos.
- **Anti-spam (diferencial):** campo honeypot escondido (o robô recebe "sucesso" para não aprender), limite de 5 envios por IP a cada 10 minutos e token CSRF no formulário.
- **Admin:** senha única vinda de variável de ambiente, comparada com `hash_equals`; sessão com cookie `HttpOnly` e `SameSite=Strict`; limite de 5 erros de senha por sessão; `noindex`. Busca com consulta preparada e `%`/`_` tratados como texto.
- **Saída segura:** tudo que vem do banco passa por `htmlspecialchars`; no CSV, células que começam com `=`, `+`, `-` ou `@` recebem um apóstrofo (evita injeção de fórmula no Excel).
- **CSV (diferencial):** botão "Baixar CSV" no admin, respeita a busca ativa, com BOM e `;` para abrir direto no Excel brasileiro.

## O que ficou de fora e por quê

- **Login com usuário e senha individuais, troca de senha, 2FA:** o briefing pede "senha simples". Em produção, eu usaria usuários com senha em hash.
- **Limite de senha do admin por IP:** hoje o freio é por sessão (quem apaga o cookie recomeça). O correto é por IP e em tabela, como no formulário.
- **E-mail de confirmação ao restaurante:** exigiria um serviço de envio e configuração de domínio.
- **Testes automatizados:** testei à mão com `curl` (cadastro válido, duplicado, inválido, honeypot, CSRF, limite, login, busca, CSV, escape de HTML). Falta transformar isso em suíte.
- **Paginação do admin:** a lista carrega tudo. Para milhares de cadastros, precisa paginar.
- **Preços e planos:** os valores (R$ 49 e R$ 99) e os itens de cada plano são de exemplo, já que a plataforma é fictícia.

## Como usei IA

- **Ferramenta:** Claude (Anthropic), em conversa de chat, com acesso a um terminal para rodar o PHP e os testes com `curl`.
- **Onde ajudou:** estrutura do projeto, validações (navegador e servidor), tratamento de e-mail duplicado, honeypot, limite de tentativas, admin com busca, CSV e este README.
- **O que a IA errou e foi corrigido:**
  - O limite de envios por IP usava só o `REMOTE_ADDR`. Atrás de um proxy (Render, Railway) todos os visitantes pareceriam o mesmo IP e seriam bloqueados juntos. Corrigi com a variável `TRUST_PROXY`.
  - O admin foi feito sem senha padrão de propósito: sem `ADMIN_PASSWORD`, ele fica desativado.
  - Os testes a que a IA se refere foram feitos só por `curl`, sem abrir o site num navegador. O teste visual e o fluxo de ponta a ponta no navegador ficaram para a minha conferência.
- **O que eu conferi:** abri o site publicado, fiz um cadastro completo, testei no celular, tentei um e-mail repetido e entrei no admin. _(Apague o que você não fez de fato antes de enviar.)_
