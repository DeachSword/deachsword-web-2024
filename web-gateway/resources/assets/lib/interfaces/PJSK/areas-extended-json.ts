import { CommentBundleJson } from "./comment-bundle-json";
import { CommonExtendedJson } from "./common-extended-json";

interface AreasTalksExtendedJson extends CommonExtendedJson {
}

interface AreasTalkMapAnimationData {
    direction: number;
    cell_position: {
        x: number;
        y: number;
    };
    svg?: string;
}

interface AreasTalkMapSummaryData {
    character_id: number;
    character_name: string;
    messages: string[];
    animations?: AreasTalkMapAnimationData[];
}


interface AreasTalkMapData {
    summarys: AreasTalkMapSummaryData[];
    svgs: string;
}

interface AreasTalkScenarioTalkData {
    text: string;
    display_name: string;
    characters: number[];
}

interface AreasTalkScenarioCharacterData {
    id: number;
    icon: string;
}

interface AreasTalkScenarioData {
    id: string;
    area_map_id: string;
    talks: AreasTalkScenarioTalkData[];
    characters: AreasTalkScenarioCharacterData[];
    cmt?: CommentBundleJson;
}

interface RespAreasTalksInitData {
    init_ids: string[];
    init_datas: { [key: string]: AreasTalkMapData };
}

interface RespAreasTalksScenarioInitData {
    scenario_ids: string[];
    scenario_datas: { [key: string]: AreasTalkScenarioData };
}

export { AreasTalksExtendedJson,RespAreasTalksInitData,RespAreasTalksScenarioInitData,AreasTalkMapData, AreasTalkScenarioData }