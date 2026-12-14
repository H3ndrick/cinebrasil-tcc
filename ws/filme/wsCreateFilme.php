<?php 
    include "../../includes/functions.php";

    if($_SERVER["REQUEST_METHOD"] == "POST"){
        $idFilme = (int)($_POST["id"] ?? 0);
        $conn = connect();

        if($idFilme <= 0 || chatSql($conn, "SELECT 1 FROM filmes_removidos WHERE id = ?", "i", $idFilme)){
            $response = ['sucess' => false, 'mensagem' => 'Este filme não está disponível no CineBrasil.'];
        } else if(filmeJaCadastrado($conn, $idFilme)){
            $response = ['sucess' => true, 'mensagem' => 'Filme já foi cadastrado anteriormente no sistema', 'idFilme' => $idFilme];
        } else {
            // os dados vêm direto do TMDb, nunca do cliente
            $filme = tmdbGet("movie/$idFilme");
            $isBrasileiro = $filme && in_array('BR', array_column($filme["production_countries"] ?? [], 'iso_3166_1'));

            if(!$isBrasileiro || empty($filme["release_date"])){
                $response = ['sucess' => false, 'mensagem' => 'Filme não encontrado.'];
            } else {
                $capa = $filme["poster_path"] ? "https://image.tmdb.org/t/p/w500" . $filme["poster_path"] : "assets/img/capa-filme.png";
                $foto = $filme["backdrop_path"] ? "https://image.tmdb.org/t/p/w1280" . $filme["backdrop_path"] : $capa;

                $ok = createFilme($conn, $idFilme, $filme["title"], $filme["release_date"], $filme["overview"] ?: 'Sinopse indisponível.', $capa, $foto);
                $response = $ok
                    ? ['sucess' => true, 'mensagem' => 'Filme cadastrado com sucesso!', 'idFilme' => $idFilme]
                    : ['sucess' => false, 'mensagem' => 'Algo deu errado, o filme não foi cadastrado com sucesso.'];
            }
        }

        disconnect($conn);
        responderJson($response);
    }
