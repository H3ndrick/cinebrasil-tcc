<?php
    // Termos de Uso e Política de Privacidade. Ao alterar o texto, atualize TERMOS_VERSAO em includes/conta.php
    include "includes/conta.php";
    include "includes/head.php";
    include "includes/header.php";

    $contato = config('CONTATO_EMAIL', config('MAIL_FROM'));
?>
    <main class="container doc-page">
        <article class="terms">
            <p class="terms-kicker">Instrumento particular de adesão</p>
            <h1>Termos de Uso e Política de Privacidade</h1>
            <p class="text-white-50">Versão <?= e(TERMOS_VERSAO) ?> · Em conformidade com a Lei nº 13.709/2018 (LGPD)</p>

            <aside class="terms-summary">
                <h2>Resumo</h2>
                <p>Este resumo facilita a leitura e não substitui o texto integral.</p>
                <ul>
                    <li>O Cine Brasil é uma plataforma gratuita para descobrir, avaliar e comentar filmes brasileiros.</li>
                    <li>Tratamos apenas os dados necessários ao serviço. <strong>Não vendemos dados</strong> e não usamos publicidade.</li>
                    <li>Você pode baixar seus dados ou excluir sua conta a qualquer momento em <strong>Editar perfil</strong>.</li>
                    <li>Avaliações, listas, comunidades e publicações são públicas para os outros usuários.</li>
                </ul>
            </aside>

            <p>Pelo presente instrumento, de um lado o <strong>CINE BRASIL</strong>, plataforma disponibilizada neste site e em seu aplicativo instalável, doravante <strong>CONTROLADOR</strong>; e, de outro, a pessoa física que realiza o cadastro, doravante <strong>USUÁRIO</strong>, ajustam os presentes Termos de Uso e Política de Privacidade.</p>
            <p>O aceite se dá eletronicamente, pela marcação da caixa de concordância no cadastro. O CONTROLADOR registra a data, a hora e a versão do documento aceito, como prova do consentimento (art. 8º, § 2º, da LGPD).</p>

            <section>
                <h2><span>Cláusula Primeira</span> Do objeto</h2>
                <p><b>1.1.</b> O objeto deste instrumento é o uso gratuito da plataforma, que permite ao USUÁRIO pesquisar filmes nacionais, publicar avaliações, criar e salvar listas, participar de comunidades, publicar e comentar, e seguir outros usuários.</p>
                <p><b>1.2.</b> As informações sobre filmes vêm da base pública do The Movie Database (TMDb). O Cine Brasil não é afiliado ao TMDb.</p>
            </section>

            <section>
                <h2><span>Cláusula Segunda</span> Do cadastro e da conta</h2>
                <p><b>2.1.</b> O USUÁRIO declara que as informações fornecidas são verdadeiras e é responsável pelo sigilo da sua senha.</p>
                <p><b>2.2.</b> A senha é armazenada apenas em forma de <em>hash</em> criptográfico, que não permite recuperá-la. Em caso de esquecimento, o USUÁRIO pode redefini-la por um link enviado ao e-mail cadastrado.</p>
                <p><b>2.3.</b> O USUÁRIO pode ativar a verificação em duas etapas, que exige um código enviado por e-mail a cada login.</p>
            </section>

            <section>
                <h2><span>Cláusula Terceira</span> Das regras de conduta</h2>
                <p><b>3.1.</b> É vedado publicar conteúdo ilegal, ofensivo, discriminatório, que viole direitos de terceiros, spam ou dados pessoais de outras pessoas.</p>
                <p><b>3.2.</b> Os administradores podem reter para análise, remover conteúdo e suspender contas que violem estas regras.</p>
                <p><b>3.3.</b> O USUÁRIO é o único responsável pelo conteúdo que publica e concede ao CONTROLADOR licença gratuita para exibi-lo na plataforma enquanto a conta existir.</p>
            </section>

            <section>
                <h2><span>Cláusula Quarta</span> Dos dados pessoais tratados</h2>
                <ol class="terms-alpha">
                    <li><strong>Dados de cadastro:</strong> nome de usuário, e-mail, senha (em <em>hash</em>), foto e biografia opcionais;</li>
                    <li><strong>Conteúdo:</strong> avaliações, listas, comunidades, publicações, comentários, votos e quem você segue;</li>
                    <li><strong>Dados técnicos:</strong> cookie de sessão e o endereço IP, usado só para limitar tentativas de login e cadastro;</li>
                    <li><strong>Registro do aceite:</strong> data, hora e versão destes termos.</li>
                </ol>
                <p><b>4.1.</b> Não tratamos dados pessoais sensíveis (art. 5º, II, da LGPD) nem usamos cookies de rastreamento ou publicidade.</p>
            </section>

            <section>
                <h2><span>Cláusula Quinta</span> Das finalidades e bases legais</h2>
                <ol class="terms-alpha">
                    <li>Prestar o serviço e manter a conta: execução de contrato (art. 7º, V);</li>
                    <li>Enviar e-mails de confirmação, códigos de acesso, redefinição de senha e avisos de segurança: execução de contrato (art. 7º, V);</li>
                    <li>Prevenir fraudes e acessos indevidos: legítimo interesse (art. 7º, IX);</li>
                    <li>Guardar a prova do aceite destes termos: cumprimento de obrigação legal (art. 7º, II).</li>
                </ol>
            </section>

            <section>
                <h2><span>Cláusula Sexta</span> Do compartilhamento</h2>
                <p><b>6.1.</b> Os dados não são vendidos. São compartilhados apenas com operadores necessários ao serviço: o provedor de hospedagem e o Brevo (envio de e-mails, que recebe o e-mail e o nome de usuário).</p>
                <p><b>6.2.</b> Bibliotecas de interface são carregadas de CDNs públicas (jsDelivr, cdnjs), que recebem o endereço IP do navegador ao entregar os arquivos.</p>
                <p><b>6.3.</b> Os dados podem ser fornecidos a autoridades mediante ordem judicial ou requisição legal.</p>
            </section>

            <section>
                <h2><span>Cláusula Sétima</span> Da retenção e eliminação</h2>
                <p><b>7.1.</b> Os dados ficam guardados enquanto a conta existir. Ao excluir a conta, os dados de cadastro e todo o conteúdo publicado são eliminados de imediato, incluindo as comunidades das quais o USUÁRIO é dono.</p>
                <p><b>7.2.</b> Códigos e links enviados por e-mail expiram em até 48 horas e são de uso único.</p>
            </section>

            <section>
                <h2><span>Cláusula Oitava</span> Dos direitos do titular</h2>
                <p><b>8.1.</b> Nos termos do art. 18 da LGPD, o USUÁRIO pode, a qualquer tempo: confirmar a existência de tratamento; acessar e corrigir seus dados (em Editar perfil); obter a portabilidade, baixando todos os seus dados em formato JSON; solicitar a eliminação, excluindo a conta; e revogar o consentimento.</p>
                <p><b>8.2.</b> Outras solicitações e dúvidas: <?= $contato ? '<a href="mailto:' . e($contato) . '">' . e($contato) . '</a>' : 'pelo e-mail de contato da plataforma' ?>. O USUÁRIO também pode peticionar à ANPD.</p>
            </section>

            <section>
                <h2><span>Cláusula Nona</span> Da segurança</h2>
                <p><b>9.1.</b> Adotamos medidas técnicas como senhas com <em>hash</em>, cookies protegidos, limite de tentativas, verificação de arquivos enviados e verificação em duas etapas opcional. Nenhum sistema é totalmente imune; incidentes relevantes serão comunicados ao USUÁRIO e à ANPD (art. 48).</p>
            </section>

            <section>
                <h2><span>Cláusula Décima</span> Das alterações e do foro</h2>
                <p><b>10.1.</b> Estes termos podem ser atualizados. Mudanças relevantes serão informadas na plataforma, com nova versão e data.</p>
                <p><b>10.2.</b> Aplica-se a legislação brasileira. Fica eleito o foro do domicílio do USUÁRIO.</p>
            </section>
        </article>
    </main>
<?php include "includes/fim.php"; ?>
