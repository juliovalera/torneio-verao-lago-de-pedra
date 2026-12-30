<?php
declare(strict_types=1);

final class MataMata
{
    public const FASES = [5=>'Quartas de final',9=>'Semifinais',11=>'Decisões'];
    public const RESERVA = 11;

    public static function fase(int $numero): int
    {
        return $numero<9 ? 5 : ($numero<11 ? 9 : 11);
    }

    public static function titulo(int $numero): string
    {
        return match ($numero) {
            11=>'Terceiro lugar', 12=>'Final', default=>sprintf('Grupo %02d',$numero)
        };
    }

    public static function resultado(array $j): array
    {
        if ($j['ga']===null) throw new DomainException('Há partidas sem resultado.');
        $dif=$j['ga']-$j['gb'];
        if (!$dif && $j['pa']!==null) $dif=$j['pa']-$j['pb'];
        if (!$dif) throw new DomainException('Desempate pendente em '.self::titulo($j['grupo']).'.');
        return $dif>0 ? [$j['a'],$j['b']] : [$j['b'],$j['a']];
    }

    public static function proxima(array $grupos,array $jogos,array $chaves): array
    {
        if (!$chaves) {
            foreach ($jogos as $j) if ($j['ga']===null) throw new DomainException('Conclua a fase de grupos para liberar as quartas.');
            foreach (Jogos::tabela($grupos,$jogos) as $g=>$linhas) {
                $pos=array_column($linhas,'pos');
                if ($pos[1]===1 || $pos[2]===2) throw new DomainException("Empate pendente nas vagas do Grupo 0$g.");
                [$primeiro[$g],$segundo[$g]]=array_keys($linhas);
            }
            return [5=>[$primeiro[1],$segundo[3]],6=>[$primeiro[3],$segundo[1]],
                    7=>[$primeiro[2],$segundo[4]],8=>[$primeiro[4],$segundo[2]]];
        }
        foreach ($chaves as $n=>$j) [$vence[$n],$perde[$n]]=self::resultado($j);
        if (!isset($vence[9])) return [9=>[$vence[5],$vence[7]],10=>[$vence[6],$vence[8]]];
        if (!isset($vence[11])) return [11=>[$perde[9],$perde[10]],12=>[$vence[9],$vence[10]]];
        return [];
    }

    public static function podio(array $chaves): array
    {
        return [...self::resultado($chaves[12]),...self::resultado($chaves[11])];
    }

    public static function programar(array $cfg,array $jogos,array $chaves): array
    {
        $fimGrupos=max(array_column($jogos,'horario'))+60*($cfg['bloco']+$cfg['descanso']);
        $cfg['inicio']=max($cfg['inicio'],$fimGrupos);
        if (date('Ymd',$cfg['inicio'])!==date('Ymd',$jogos[0]['horario'])) throw new DomainException('Sem tempo no dia para as eliminatórias.');
        $cfg['bloco']+=self::RESERVA;
        // Uma fase nova começa depois do último bloco anterior e do descanso,
        // sem arredondar esse descanso para um bloco eliminatório inteiro.
        $fase=self::fase(max(array_keys($chaves)));
        foreach ($chaves as &$j) {
            $j['rodada']=self::fase($j['grupo']);
            if ($j['rodada']<$fase) {
                $cfg['inicio']=max($cfg['inicio'],$j['horario']+60*($cfg['bloco']+$cfg['descanso']));
            }
        }
        unset($j);
        if (date('Ymd',$cfg['inicio'])!==date('Ymd',$jogos[0]['horario'])) throw new DomainException('A fase não cabe no dia do evento.');
        return Jogos::programar($chaves,$cfg);
    }
}