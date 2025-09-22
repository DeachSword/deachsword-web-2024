<?php

namespace App\Models\pjsk\Gacha;

use App\Models\pjsk\ProjectSekai;
use App\Models\pjsk\SekaiHelper;

class GachaModel
{
    public static function tryGacha(array $probs, array $gachaDetails, int $execCount, array $overRarity = [], bool $overWeight = false, array $gachaPickups = []){
        $probWeights = [];
        foreach($probs as $_key => $prob){
            $probWeights[$_key] = 0;
        }
        $cardsDB = ProjectSekai::getMasterData('cards');
        $cards = [];
        $result = [];
        $gachaObjects = [];
        foreach($cardsDB as $card){
            $cards[$card['id']] = $card;
        }
        foreach($gachaDetails as $gachaDetail){
            $_card = $cards[$gachaDetail['cardId']];
            $_rarity = SekaiHelper::GetRatityByType($_card['cardRarityType']) - 1;
            $_weight = $gachaDetail['weight'];
            $probWeights[$_rarity] += $_weight;
        }
        foreach($gachaDetails as $gachaDetail){
            $_card = $cards[$gachaDetail['cardId']];
            $_rarity = SekaiHelper::GetRatityByType($_card['cardRarityType']) - 1;
            $_weight = $gachaDetail['weight'];
            $_cardRarity =  $_rarity + 1;
            if($_cardRarity == 7){
                $_cardRarity = 4;
            }
            $gachaObjects[] = [
                'cardId' => $gachaDetail['cardId'],
                'cardRarity' => $_cardRarity,
                'cardProb' => $probs[$_rarity] / $probWeights[$_rarity] * $_weight,
                'isPickUp' => in_array($gachaDetail['cardId'], $gachaPickups),
                'isLowToHigh' => false,
                'execCount' => 1
            ];
        }
        $result = self::doGacha($gachaObjects, $execCount);
        foreach($overRarity as $or_k => $or_v){
            $now_min_rarity = 0;
            $result_over = [];
            $result_not_over = [];
            foreach($result as $res){
                if($res['cardRarity'] > $now_min_rarity){
                    $now_min_rarity = $res['cardRarity'];
                }
                if($res['cardRarity'] >= $or_k){
                    $result_over[] = $res;
                }else{
                    $result_not_over[] = $res;
                }
            }
            if(count($result_over) < $or_v){
                for ($round = count($result_over); $round < $or_v; $round++) { 
                    $del_data = array_pop($result_not_over);
                    $i = 0;
                    while(true){
                        $gachaObjects2 = [];
                        foreach($gachaObjects as $gachaObject){
                            if($gachaObject['cardRarity'] >= $or_k){
                                $gachaObjects2[] = $gachaObject;
                            }
                        }
                        $result2 = self::doGacha($gachaObjects2, 1);
                        $i++;
                        $isLowToHigh = true;
                        foreach ($result2 as $res2) {
                            if($res2['cardRarity'] < $or_k){
                                $isLowToHigh = false;
                            }
                        }
                        if($isLowToHigh) break;
                    }
                    foreach ($result2 as $res2) {
                        $res2['isLowToHigh'] = true;
                        $res2['execCount'] = $i;
                        $result_index = array_search($del_data, $result);
                        $result[$result_index] = $res2;
                    }
                }
            }
        }
        if($overWeight){
            $isOverWeight = false;
            foreach ($result as $res){
                if($res['isPickUp']){
                    $isOverWeight = true;
                    break;
                }
            }
            if(!$isOverWeight){
                $result_not_over = $result;
                $del_data = array_pop($result_not_over);
                $gachaObjects2 = [];
                foreach($gachaObjects as $gachaObject){
                    if($gachaObject['isPickUp']){
                        $gachaObjects2[] = $gachaObject;
                    }
                }
                $result2 = self::doGacha($gachaObjects2, 1);
                foreach ($result2 as $res2) {
                    $res2['isLowToHigh'] = true;
                    $result_index = array_search($del_data, $result);
                    $result[$result_index] = $res2;
                }
            }
        }
        return $result;
    }

    public static function doGacha(array $gachaObjects, int $count, array $data=[], array &$resDatas=[])
    {
        $res = null;
        
        if($count == 0) return "";
        
        $total = 0;
        foreach($gachaObjects as $gachaObject){
            $total += $gachaObject['cardProb'];
        }

        $p = mt_rand(0, $total) +  mt_rand() / mt_getrandmax();
        $real_p = $p;
        $i = 0;
        foreach ($gachaObjects as $v){
            $i++;
            $res = $v;
            $cardProb = $v['cardProb'];
            if($p < $cardProb){
                break;
            }
            $p -= $cardProb;
        }
        $count -= 1;
        $res['seq'] = uniqid('ds_gacha_', true);
        $res['gachaProb'] = $p;
        $res['execCount'] = $i;
        $data[] = $res;
        $cardId = $res['cardId'];
            
        if(!isset($resDatas[$cardId])) $resDatas[$cardId] = 0;
        $resDatas[$cardId]++;
        
        if($count >= 1){
            $data = self::doGacha($gachaObjects, $count, $data, $resDatas);
        }
        return $data;
    }
}