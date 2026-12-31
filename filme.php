<?php
    include "includes/functions.php";

    $conn = connect();
    $idFilme = (int)($_GET["id"] ?? 0);
    $filme = getFilmeById($conn, $idFilme);

    if(!$filme){
        // id do TMDb de um filme que está aqui com outro id (link antigo do repetido): leva para ele de vez
        if($original = idFilmeNoSite($conn, $idFilme)){
            http_response_code(301);
            irPara("filme/$original");
        }
        irPara("filmes.php");
        exit();
    }

    $idLogado = idUsuarioLogado($conn);
    $idUsuario = $idLogado ? ["id_usuario" => $idLogado] : null;
    $isAdm = isAdm($conn, $idLogado);

    $tituloPagina = $filme["titulo"];
    include "includes/head.php";
?>
    <?php
        [$ano, $mes, $dia] = explode('-', $filme["dataDeLancamento"]);
        $minhaAnalise = $idLogado && jaAnalisei($conn, $idFilme, $idLogado) ? getAnaliseById($conn, $idFilme, $idLogado) : null;
        $minhaRetida = $minhaAnalise && isAnaliseRetida($conn, $idFilme, $idLogado);
        $naWatchlist = $idLogado && naWatchlist($conn, $idLogado, $idFilme);
        $scripts = [
            'assets/js/filme/createAnalise.js',
            'assets/js/filme/getAnalisesFilme.js',
            'assets/js/favoritos.js',
        ];
        if ($idLogado) array_push($scripts, 'assets/js/filme/gerenciarLista.js', 'assets/js/filme/watchlist.js', 'assets/js/denunciar.js');
    ?>
    <input type="hidden" id="idUsuarioLogado" value="<?= (int)$idLogado ?>">
    <input type="hidden" id="inputIdFilme" value="<?= $idFilme ?>">
    <?php include "includes/header.php"; ?>

    <main>
        <?php $fundo = backdropFilme($filme); $detalhes = detalhesFilme($filme); ?>
        <div class="filme-backdrop" style="--fundo-sm: url('<?= urlCss($fundo['sm']) ?>'); --fundo-lg: url('<?= urlCss($fundo['lg']) ?>')" role="img" aria-label="Cena de <?= e($filme["titulo"]) ?>"></div>

        <div class="container filme-pagina">
            <aside class="filme-poster">
                <img src="<?= e($filme["capa"]) ?>" alt="Pôster de <?= e($filme["titulo"]) ?>" draggable="false">
            </aside>

            <div class="filme-meio">
            <header class="filme-titulo">
                <h1><?= e($filme["titulo"]) ?></h1>
                <p class="filme-meta">Lançado em <?= (int)$dia ?> de <?= mb_strtolower(numeroPraMes($mes)) ?> de <?= e($ano) ?><?php if (!empty($detalhes['duracao'])): ?> · <?= intdiv($detalhes['duracao'], 60) ? intdiv($detalhes['duracao'], 60) . ' h ' : '' ?><?= $detalhes['duracao'] % 60 ? $detalhes['duracao'] % 60 . ' min' : '' ?><?php endif; ?></p>
                <?php if ($detalhes['generos']): ?>
                    <ul class="filme-generos">
                        <?php foreach ($detalhes['generos'] as $g): if (isset(GENEROS[$g])): ?><li><a href="filmes.php#genero-<?= (int)$g ?>"><?= e(GENEROS[$g]) ?></a></li><?php endif; endforeach; ?>
                    </ul>
                <?php endif; ?>
            </header>

            <div class="filme-sinopse">
                <p><?= e($filme["sinopse"]) ?></p>
            </div>

            <?php if ($detalhes['direcao'] || $detalhes['elenco']): ?>
                <section class="filme-creditos">
                    <?php foreach (['Direção' => $detalhes['direcao'], 'Elenco' => $detalhes['elenco']] as $rotulo => $pessoas): if (!$pessoas) continue; ?>
                        <h2 class="secao-rotulo"><?= $rotulo ?></h2>
                        <div class="carrossel">
                        <button type="button" class="carrossel-seta anterior" aria-label="Anteriores"><i class="bi bi-chevron-left"></i></button>
                        <ul class="elenco">
                            <?php foreach ($pessoas as $pessoa): ?>
                                <li>
                                    <a<?= $pessoa['id'] ? ' href="' . e(urlPessoa($pessoa['id'], $pessoa['nome'])) . '"' : '' ?>>
                                    <?php if ($pessoa['foto']): ?>
                                        <img src="<?= e($pessoa['foto']) ?>" alt="" loading="lazy">
                                    <?php else: ?>
                                        <span class="elenco-sem-foto"><i class="bi bi-person"></i></span>
                                    <?php endif; ?>
                                    <strong><?= e($pessoa['nome']) ?></strong>
                                    <?php if ($pessoa['personagem']): ?><small><?= e($pessoa['personagem']) ?></small><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="carrossel-seta proxima" aria-label="Próximos"><i class="bi bi-chevron-right"></i></button>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <section class="filme-analises">
                <div class="analises-topo">
                    <h2 class="secao-rotulo">Análises</h2>
                    <div class="analises-abas" role="tablist" aria-label="Ordenar análises">
                        <button type="button" role="tab" data-ordem="relevantes" aria-selected="true">Mais relevantes</button>
                        <button type="button" role="tab" data-ordem="recentes" aria-selected="false">Recentes</button>
                    </div>
                </div>
                <div id="container-avaliacoes-filme" class="limitada" data-rotulo="Mostrar mais análises"></div>
                <script>document.getElementById('container-avaliacoes-filme').innerHTML = esqueletoTrecho('analise', 2);</script>
            </section>
            </div>

            <aside class="filme-lateral">
                <div class="painel painel-avaliacao" id="containerAvaliacaoUsuario">
                    <?php if (!$idLogado): ?>
                        <div class="painel-titulo"><span>Avaliar</span></div>
                        <a href="login.php" class="star-rating estrelas-grandes estrelas-convite" aria-label="Entre para avaliar"><?php for ($i = 1; $i <= 5; $i++) echo estrelaHtml(0); ?></a>
                        <p class="painel-dica"><a href="login.php">Entre</a> para avaliar e montar sua watchlist</p>
                    <?php elseif ($minhaAnalise): ?>
                        <div class="minha-cabeca">
                            <span class="painel-rotulo">Sua avaliação</span>
                            <strong class="minha-nota-num"><?= number_format((float)$minhaAnalise["nota"], 1, '.', '') ?></strong>
                        </div>
                        <div class="estrelas-grandes"><?= gerarEstrelas($minhaAnalise["nota"]) ?></div>
                        <?php if ($minhaAnalise["comentario"] !== ''): ?>
                            <p class="minha-analise-texto recolhivel"><?= textoComMencoes($conn, $minhaAnalise["comentario"]) ?></p>
                        <?php endif; ?>
                        <?php if ($minhaRetida): ?>
                            <p class="painel-aviso"><i class="bi bi-hourglass-split"></i> Em revisão pela moderação</p>
                        <?php else: ?>
                            <div class="minha-acoes">
                                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAvaliarFilme"><i class="bi bi-pencil"></i> Editar</button>
                                <?php $dados = dadosImagemAvaliacao($conn, $filme, getUsuarioById($conn, $idLogado)["username"], $minhaAnalise)
                                    + ['link' => "filme.php?id=$idFilme#avaliacao-$idFilme-$idLogado"]; ?>
                                <button type="button"<?php foreach ($dados as $nome => $valor) echo ' data-' . $nome . '="' . e($valor) . '"'; ?>><i class="bi bi-share"></i> Compartilhar</button>
                                <button type="button" class="perigo" data-excluir="analise" data-id="<?= $idFilme ?>" data-autor="<?= (int)$idLogado ?>"><i class="bi bi-trash3"></i> Excluir</button>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="painel-titulo"><span>Avaliar</span></div>
                        <div id="star-rating-rapido" class="star-rating estrelas-grandes" role="radiogroup" aria-label="Escolha sua nota"><?php for ($i = 1; $i <= 5; $i++) echo estrelaHtml(0, $i); ?></div>
                        <p class="painel-dica" id="dicaNotaRapida"></p>
                    <?php endif; ?>
                </div>

                <div class="acoes-filme">
                    <?= botaoFavoritoHtml('filme', $idFilme, $idLogado && ehFavorito($conn, $idLogado, 'filme', $idFilme), 'acao-filme') ?>
                    <?php if ($idLogado): ?>
                        <button type="button" class="acao-filme<?= $naWatchlist ? ' ativo' : '' ?>" id="btnWatchlist" data-id-filme="<?= $idFilme ?>" aria-pressed="<?= $naWatchlist ? 'true' : 'false' ?>">
                            <i class="bi <?= $naWatchlist ? 'bi-bookmark-check-fill' : 'bi-bookmark-plus' ?>"></i><span><?= $naWatchlist ? 'Na watchlist' : 'Watchlist' ?></span>
                        </button>
                        <button type="button" class="acao-filme" data-bs-toggle="modal" data-bs-target="#modalAdicionarLista">
                            <i class="bi bi-collection"></i><span>Lista</span>
                        </button>
                    <?php endif; ?>
                </div>
                <?php if ($idLogado && $isAdm): ?>
                    <div class="painel painel-adm">
                        <div class="painel-titulo"><span><i class="bi bi-shield-check"></i> Administração</span></div>
                        <ul class="adm-acoes">
                            <li><button type="button" data-bs-toggle="modal" data-bs-target="#modalEditarFilme"><i class="bi bi-pencil"></i><span>Editar filme</span><i class="bi bi-chevron-right"></i></button></li>
                            <li><button type="button" data-bs-toggle="modal" data-bs-target="#modalReportarFilme"><i class="bi bi-exclamation-triangle"></i><span>Reportar problema</span><i class="bi bi-chevron-right"></i></button></li>
                            <li><button type="button" class="perigo" id="btnExcluirFilme"><i class="bi bi-trash3"></i><span>Excluir filme</span><i class="bi bi-chevron-right"></i></button></li>
                        </ul>
                    </div>
                <?php elseif ($idLogado): ?>
                    <div class="filme-gestao">
                        <button type="button" class="filme-gestao-btn" data-bs-toggle="modal" data-bs-target="#modalReportarFilme"><i class="bi bi-exclamation-triangle"></i> Reportar problema</button>
                    </div>
                <?php endif; ?>

                <div class="painel">
                    <div class="painel-titulo"><span>Avaliações</span><a href="#container-avaliacoes-filme" id="qntAnalisesTexto">0 análises</a></div>
                    <div class="histograma">
                        <div class="histo-col">
                            <div class="histo-barras" id="histograma" aria-label="Distribuição das notas"></div>
                            <div class="histo-legenda"><span>½ <i class="bi bi-star-fill"></i></span><span>5 <i class="bi bi-star-fill"></i></span></div>
                        </div>
                        <div class="histo-media"><strong id="mediaAvaliacoes">–</strong></div>
                    </div>
                </div>
            </aside>

            <section class="filme-onde">
                <h2 class="secao-rotulo">Onde assistir</h2>
                <?php if ($detalhes['onde']): ?>
                    <?php foreach ($detalhes['onde'] as $tipo => $servicos): ?>
                        <div class="onde-grupo">
                            <span><?= e($tipo) ?></span>
                            <ul>
                                <?php foreach ($servicos as $servico): ?>
                                    <li title="<?= e($servico['nome']) ?>"><img src="<?= e($servico['logo']) ?>" alt="<?= e($servico['nome']) ?>" loading="lazy"></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="onde-vazio">Sem opções de streaming no Brasil no momento.</p>
                <?php endif; ?>
            </section>
        </div>
    </main>

    <?php if ($idLogado): ?>
        <div class="modal fade" id="modalAvaliarFilme" tabindex="-1" aria-labelledby="modalAvaliarFilmeLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="formAvaliarFilme"<?= $minhaAnalise ? ' data-edicao="1"' : '' ?>>
                    <div class="modal-header avaliar-cabecalho">
                        <img src="<?= e($filme["capa"]) ?>" alt="">
                        <div>
                            <span class="avaliar-rotulo"><?= $minhaAnalise ? 'Editar avaliação' : 'Avaliar' ?></span>
                            <h5 class="modal-title" id="modalAvaliarFilmeLabel"><?= e($filme["titulo"]) ?> <span class="filme-ano"><?= e($ano) ?></span></h5>
                        </div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="idFilme" value="<?= $idFilme ?>">
                        <div class="avaliar-nota">
                            <div id="star-rating" class="star-rating estrelas-grandes" role="radiogroup" aria-label="Nota de meia a cinco estrelas"><?php for ($i = 1; $i <= 5; $i++) echo estrelaHtml(0, $i); ?></div>
                            <output id="notaTexto" class="nota-texto">–</output>
                        </div>
                        <input type="hidden" name="nota" id="notaAvaliacao" value="<?= $minhaAnalise ? e($minhaAnalise["nota"]) : '' ?>">
                        <label for="comentarioAvaliacao" class="visually-hidden">Comentário</label>
                        <?php [$textoEdicao, $mencoesEdicao] = mencoesParaEdicao($conn, $minhaAnalise["comentario"] ?? ''); ?>
                        <textarea class="form-control avaliar-texto" id="comentarioAvaliacao" name="comentario" rows="4" maxlength="255" placeholder="Escreva sua análise (opcional). Use @ para mencionar" data-mencoes><?= e($textoEdicao) ?></textarea>
                        <input type="hidden" name="mencoes" value="<?= e(json_encode($mencoesEdicao)) ?>">
                        <div class="avaliar-rodape"><div class="error" id="erroAvaliacao" role="alert"></div><small id="contadorAvaliacao">0/255</small></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary" id="btnEnviarAnalise"><?= $minhaAnalise ? 'Salvar' : 'Publicar' ?></button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="modalAdicionarLista" tabindex="-1" aria-labelledby="modalAdicionarListaLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalAdicionarListaLabel">Adicionar às listas</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body">
                        <div id="listasUsuarioContainer" class="scrollable-div"></div>
                        <div class="d-flex gap-2 mt-3">
                            <input type="text" id="novaListaTitulo" class="form-control" placeholder="Nova lista">
                            <button class="btn btn-outline-light" id="btnCriarLista" aria-label="Criar lista"><i class="bi bi-plus-lg"></i></button>
                        </div>
                        <div class="error" id="tituloNovaListaError"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-light" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" id="btnSalvarListas">Salvar</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php if ($idLogado): echo modalDenunciaHtml(); ?>
    <div class="modal fade" id="modalReportarFilme" tabindex="-1" aria-labelledby="modalReportarFilmeTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" id="formReportarFilme">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalReportarFilmeTitulo">Reportar problema em <?= e($filme["titulo"]) ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="denuncia-motivos">
                        <?php foreach (motivosReporteFilme() as $chave => $rotulo): ?>
                            <label class="denuncia-motivo"><input type="radio" name="motivo" value="<?= $chave ?>" required> <span><?= e($rotulo) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <label class="form-label mt-3" for="reporteDetalhes">Detalhes</label>
                    <textarea class="form-control" id="reporteDetalhes" name="detalhes" rows="3" maxlength="500" placeholder="Ex.: o ano certo é 2003"></textarea>
                    <div class="error mt-2" id="reporteErro" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-pilula btn-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Enviar</button>
                </div>
            </form>
        </div>
    </div>
    <?php if ($isAdm): ?>
    <div class="modal fade" id="modalEditarFilme" tabindex="-1" aria-labelledby="modalEditarFilmeTitulo" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <form class="modal-content" id="formEditarFilme" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarFilmeTitulo">Editar filme</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label" for="edTitulo">Título</label><input class="form-control" id="edTitulo" name="titulo" maxlength="255" value="<?= e($filme["titulo"]) ?>" required></div>
                        <div class="col-md-4"><label class="form-label" for="edData">Lançamento</label><input class="form-control" type="date" id="edData" name="data" value="<?= e($filme["dataDeLancamento"]) ?>" required></div>
                        <div class="col-12"><label class="form-label" for="edSinopse">Sinopse</label><textarea class="form-control" id="edSinopse" name="sinopse" rows="4"><?= e($filme["sinopse"]) ?></textarea></div>
                        <div class="col-md-6"><?= campoCreditos('Direção', 'direcao', $filme["direcao"] ?: json_encode($detalhes['direcao'], JSON_UNESCAPED_UNICODE), false, 'edDirecao') ?></div>
                        <div class="col-md-6"><?= campoCreditos('Elenco', 'elenco', $filme["elenco"] ?: json_encode($detalhes['elenco'], JSON_UNESCAPED_UNICODE), true, 'edElenco') ?></div>
                        <div class="col-md-6"><label class="form-label" for="edCapa">Nova capa</label><input class="form-control" type="file" id="edCapa" name="capa" accept=".jpg,.jpeg,.png,.webp"></div>
                        <div class="col-md-6"><label class="form-label" for="edBanner">Novo banner</label><input class="form-control" type="file" id="edBanner" name="banner" accept=".jpg,.jpeg,.png,.webp"></div>
                    </div>
                    <div class="error mt-2" id="edErro" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-pilula btn-neutro" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Salvar</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <script>
    (() => {
        const ID = <?= $idFilme ?>;
        const enviar = async (dados) => (await fetch('ws/filme/' + dados.get('_ws'), { method: 'POST', body: dados })).json();
        document.getElementById('formReportarFilme').addEventListener('submit', async e => {
            e.preventDefault();
            const dados = new FormData(e.target);
            dados.append('_ws', 'wsReportarFilme.php'); dados.append('idFilme', ID); dados.append('acao', 'reportar');
            const r = await enviar(dados);
            if (!r.sucess) return document.getElementById('reporteErro').textContent = r.mensagem;
            e.target.querySelector('.modal-body').innerHTML = '<p class="alert alert-success mb-0"><i class="bi bi-check2-circle"></i> Obrigado! A equipe vai analisar.</p>';
            e.target.querySelector('[type="submit"]').remove();
        });
        document.getElementById('formEditarFilme')?.addEventListener('submit', async e => {
            e.preventDefault();
            if (!await confirmar({ titulo: 'Salvar as alterações do filme?', botao: 'Salvar', icone: 'bi-check2' })) return;
            const botao = e.target.querySelector('[type="submit"]');
            botao.disabled = true;
            const dados = new FormData(e.target);
            dados.append('_ws', 'wsAdminFilme.php'); dados.append('id', ID); dados.append('acao', 'editar');
            const r = await enviar(dados);
            if (!r.sucess) { botao.disabled = false; return document.getElementById('edErro').textContent = r.mensagem; }
            recarregar();
        });
        if (location.hash === '#editar' && document.getElementById('modalEditarFilme')) bootstrap.Modal.getOrCreateInstance('#modalEditarFilme').show();
        document.getElementById('btnExcluirFilme')?.addEventListener('click', async () => {
            if (!await confirmar({ titulo: 'Excluir este filme?', texto: 'Some do catálogo com as avaliações e sai de todas as listas. Ele não volta pela busca do TMDb.', botao: 'Excluir', icone: 'bi-trash3', tipo: 'perigo' })) return;
            const dados = new FormData();
            dados.append('_ws', 'wsAdminFilme.php'); dados.append('id', ID); dados.append('acao', 'excluir');
            const r = await enviar(dados);
            r.sucess ? location.href = 'filmes.php' : falhou(r.mensagem);
        });
    })();
    </script>
<?php endif; ?>
<?php $scripts[] = 'assets/js/carrossel.js';
if ($isAdmHeader) $scripts[] = 'assets/js/filme/creditos.js'; include "includes/fim.php"; ?>
