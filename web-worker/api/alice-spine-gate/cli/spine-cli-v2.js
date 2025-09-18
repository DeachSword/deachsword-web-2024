#!/usr/bin/env node

import { Command } from 'commander';
import SpineResourceManager from '../lib/SpineResourceManagerV2.js';
import path from 'path';
import fs from 'fs/promises';

const program=new Command();
const manager=new SpineResourceManager();

program
    .name('spine-cli-v2')
    .description('現代化的 Spine CLI 工具 - 使用官方 Spine Runtime')
    .version('2.0.0');

// 載入 Atlas 指令
program
    .command('load-atlas')
    .description('載入 Spine Atlas 檔案')
    .argument('<atlas-path>','Atlas 檔案路徑')
    .action(async (atlasPath) => {
        try {
            const atlasName=await manager.loadAtlas(atlasPath);
            console.log(`🎉 Atlas 載入成功: ${atlasName}`);

            const info=manager.getAtlasInfo(atlasName);
            console.log(`📊 Atlas 資訊:`);
            console.log(`   - 紋理頁數: ${info.pageCount}`);
            console.log(`   - 區域數量: ${info.regionCount}`);

            info.regions.forEach((region,index) => {
                if(index<5) { // 只顯示前5個區域
                    console.log(`   ${index+1}. ${region.name} (${region.width}x${region.height})`);
                }
            });

            if(info.regions.length>5) {
                console.log(`   ... 還有 ${info.regions.length-5} 個區域`);
            }
        } catch(error) {
            console.error(`❌ 載入失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 載入骨架指令
program
    .command('load-skeleton')
    .description('載入 Spine 骨架檔案')
    .argument('<skeleton-path>','骨架檔案路徑 (.json 或 .skel)')
    .argument('<atlas-name>','Atlas 名稱')
    .action(async (skeletonPath,atlasName) => {
        try {
            let skeletonName;
            if(skeletonPath.endsWith('.json')) {
                skeletonName=await manager.loadSkeletonJson(skeletonPath,atlasName);
            } else if(skeletonPath.endsWith('.skel')) {
                skeletonName=await manager.loadSkeletonBinary(skeletonPath,atlasName);
            } else {
                throw new Error('不支援的骨架檔案格式，請使用 .json 或 .skel');
            }

            console.log(`🦴 骨架載入成功: ${skeletonName}`);
        } catch(error) {
            console.error(`❌ 載入失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 提取區域指令
program
    .command('extract-region')
    .description('提取單個區域紋理')
    .argument('<region-name>','區域名稱')
    .argument('<atlas-name>','Atlas 名稱')
    .option('-o, --output <path>','輸出路徑','./extracted-regions')
    .action(async (regionName,atlasName,options) => {
        try {
            // 確保輸出目錄存在
            await fs.mkdir(options.output,{ recursive: true });

            const canvas=await manager.extractRegionTexture(regionName,atlasName);
            const outputPath=path.join(options.output,`${regionName}.png`);
            await manager.saveRegionTexture(regionName,atlasName,outputPath);

            console.log(`✅ 區域提取成功: ${regionName}`);
            console.log(`📁 已保存到: ${outputPath}`);
        } catch(error) {
            console.error(`❌ 提取失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 提取所有區域指令
program
    .command('extract-all')
    .description('批量提取所有區域紋理')
    .argument('<atlas-name>','Atlas 名稱')
    .option('-o, --output <path>','輸出路徑','./extracted-regions')
    .action(async (atlasName,options) => {
        try {
            // 確保輸出目錄存在
            await fs.mkdir(options.output,{ recursive: true });

            const regionTextures=await manager.extractAllRegionTextures(atlasName);

            console.log(`📁 批量保存到: ${options.output}`);

            for(const [regionName,data] of regionTextures) {
                const outputPath=path.join(options.output,`${regionName}.png`);
                await fs.writeFile(outputPath,data.buffer);
                console.log(`💾 已保存: ${regionName}.png`);
            }

            console.log(`🎉 批量提取完成! 共 ${regionTextures.size} 個區域`);
        } catch(error) {
            console.error(`❌ 批量提取失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 查看資訊指令
program
    .command('info')
    .description('查看已載入的資源資訊')
    .option('-a, --atlas <name>','查看特定 Atlas 的詳細資訊')
    .action(async (options) => {
        try {
            const resources=manager.listResources();

            console.log('📋 已載入的資源:');
            console.log(`   Atlas: ${resources.atlases.length} 個`);
            console.log(`   骨架: ${resources.skeletons.length} 個`);
            console.log(`   紋理: ${resources.textures.length} 個`);
            console.log(`   快取區域: ${resources.regions.length} 個`);

            if(options.atlas) {
                const atlasInfo=manager.getAtlasInfo(options.atlas);
                if(atlasInfo) {
                    console.log(`\n🔍 Atlas 詳細資訊: ${options.atlas}`);
                    console.log(JSON.stringify(atlasInfo,null,2));
                } else {
                    console.log(`❌ Atlas 不存在: ${options.atlas}`);
                }
            }
        } catch(error) {
            console.error(`❌ 查看資訊失敗: ${error.message}`);
        }
    });

// 調試指令
program
    .command('debug')
    .description('調試區域資訊')
    .argument('<region-name>','區域名稱')
    .argument('<atlas-name>','Atlas 名稱')
    .action(async (regionName,atlasName) => {
        try {
            const debugInfo=manager.debugRegionInfo(regionName,atlasName);
            if(debugInfo) {
                console.log(`🔍 區域調試資訊: ${regionName}`);
                console.log(JSON.stringify(debugInfo,null,2));
            }
        } catch(error) {
            console.error(`❌ 調試失敗: ${error.message}`);
        }
    });

// 完整工作流程指令
program
    .command('workflow')
    .description('完整的工作流程：載入 Atlas -> 提取所有區域')
    .argument('<atlas-path>','Atlas 檔案路徑')
    .option('-o, --output <path>','輸出路徑','./extracted-regions')
    .action(async (atlasPath,options) => {
        try {
            console.log('🚀 開始完整工作流程...\n');

            // 步驟 1: 載入 Atlas
            console.log('步驟 1: 載入 Atlas');
            const atlasName=await manager.loadAtlas(atlasPath);

            // 步驟 2: 提取所有區域
            console.log('\n步驟 2: 批量提取區域');
            await fs.mkdir(options.output,{ recursive: true });
            const regionTextures=await manager.extractAllRegionTextures(atlasName);

            // 步驟 3: 保存到檔案
            console.log('\n步驟 3: 保存區域紋理');
            for(const [regionName,data] of regionTextures) {
                const outputPath=path.join(options.output,`${regionName}.png`);
                await fs.writeFile(outputPath,data.buffer);
                console.log(`💾 已保存: ${regionName}.png`);
            }

            console.log(`\n🎉 工作流程完成！`);
            console.log(`   📁 Atlas: ${atlasPath}`);
            console.log(`   📊 處理了 ${manager.getAtlasInfo(atlasName).pageCount} 個紋理頁`);
            console.log(`   ✂️ 提取了 ${regionTextures.size} 個區域`);
            console.log(`   📁 保存到: ${path.resolve(options.output)}`);
        } catch(error) {
            console.error(`❌ 工作流程失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 拼裝角色圖像指令
program
    .command('assemble-character')
    .description('拼裝角色圖像（基於 Atlas 區域）')
    .argument('<atlas-name>','Atlas 名稱')
    .option('-skel <file>','自定義佈局 JSON 檔案')
    .option('--scale <number>','縮放比例','1.0')
    .option('-o, --output <path>','輸出檔案路徑','./assembled-character.png')
    .action(async (atlasName,options) => {
        try {
            console.log(`� 開始拼裝角色圖像: ${atlasName}`);

            const scale=parseFloat(options.scale);
            const canvas=await manager.assembleCharacter(atlasName,options.skel,scale);

            // 保存到檔案
            const buffer=canvas.toBuffer('image/png');
            await fs.writeFile(options.output,buffer);

            console.log(`✅ 角色拼裝成功!`);
            console.log(`   📊 Atlas: ${atlasName}`);
            console.log(`   📏 縮放: ${scale}x`);
            console.log(`   💾 已保存到: ${path.resolve(options.output)}`);
        } catch(error) {
            console.error(`❌ 拼裝失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 完整工作流程指令（簡化版）
program
    .command('simple-workflow')
    .description('簡化工作流程：載入 Atlas -> 提取區域 -> 拼裝角色')
    .argument('<atlas-path>','Atlas 檔案路徑')
    .option('--skel <file>','自定義佈局 JSON 檔案')
    .option('--scale <number>','縮放比例','1.0')
    .option('-o, --output <path>','輸出路徑','./spine-simple-output')
    .action(async (atlasPath,options) => {
        try {
            console.log('🚀 開始簡化工作流程...\n');

            // 步驟 1: 載入 Atlas
            console.log('步驟 1: 載入 Atlas');
            const atlasName=await manager.loadAtlas(atlasPath);

            // 步驟 2: 創建輸出目錄
            await fs.mkdir(options.output,{ recursive: true });
            const regionsDir=path.join(options.output,'regions');
            await fs.mkdir(regionsDir,{ recursive: true });

            // 步驟 3: 提取所有區域
            console.log('\n步驟 2: 批量提取區域紋理');
            const regionTextures=await manager.extractAllRegionTextures(atlasName);

            for(const [regionName,data] of regionTextures) {
                const outputPath=path.join(regionsDir,`${regionName}.png`);
                await fs.writeFile(outputPath,data.buffer);
            }
            console.log(`💾 已提取 ${regionTextures.size} 個區域到: ${regionsDir}`);

            // 步驟 4: 拼裝角色
            console.log('\n步驟 3: 拼裝角色圖像');

            let skel=null;
            if(options.skel) {
                const layoutContent=await fs.readFile(options.skel,'utf-8');
                skel=JSON.parse(layoutContent);
                console.log(`📋 使用自定義佈局: ${options.skel}`);
            }

            const scale=parseFloat(options.scale);
            const canvas=await manager.assembleCharacter(atlasName,skel,scale);

            const assembledPath=path.join(options.output,'assembled-character.png');
            const buffer=canvas.toBuffer('image/png');
            await fs.writeFile(assembledPath,buffer);

            console.log(`\n🎉 簡化工作流程完成！`);
            console.log(`   📁 Atlas: ${atlasPath}`);
            console.log(`   📏 縮放: ${scale}x`);
            console.log(`   ✂️ 提取了 ${regionTextures.size} 個區域`);
            console.log(`   🎨 拼裝圖像: ${assembledPath}`);
            console.log(`   📁 輸出目錄: ${path.resolve(options.output)}`);
        } catch(error) {
            console.error(`❌ 簡化工作流程失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 清理資源指令
program
    .command('clear')
    .description('清理所有載入的資源')
    .action(() => {
        manager.clear();
        console.log('✅ 資源已清理');
    });

// 渲染骨架動畫第一幀指令
program
    .command('render-skeleton-first-frame')
    .description('渲染骨架動畫的第一幀')
    .argument('<atlas-path>','Atlas 檔案路徑')
    .argument('<skeleton-path>','骨架 JSON 檔案路徑')
    .option('--animation <name>','動畫名稱（可選）')
    .option('--skin <name>','皮膚名稱','default')
    .option('--scale <number>','縮放比例','1.0')
    .option('-o, --output <path>','輸出檔案路徑','./skeleton-first-frame.png')
    .action(async (atlasPath,skeletonPath,options) => {
        try {
            console.log('🎬 開始渲染骨架動畫第一幀...\n');

            // 步驟 1: 載入 Atlas
            console.log('步驟 1: 載入 Atlas');
            const atlasName=await manager.loadAtlas(atlasPath);

            // 步驟 2: 讀取骨架資料
            console.log('步驟 2: 讀取骨架資料');
            const skeletonContent=await fs.readFile(skeletonPath,'utf-8');
            const skeletonData=JSON.parse(skeletonContent);

            // 步驟 3: 渲染動畫第一幀
            console.log('步驟 3: 渲染動畫第一幀');
            const scale=parseFloat(options.scale);
            const canvas=await manager.renderSkeletonFirstFrame(
                atlasName,
                skeletonData,
                options.animation,
                options.skin,
                scale
            );

            // 步驟 4: 保存檔案
            console.log('步驟 4: 保存檔案');
            const buffer=canvas.toBuffer('image/png');
            await fs.writeFile(options.output,buffer);

            console.log(`\n🎉 骨架動畫第一幀渲染完成！`);
            console.log(`   📁 Atlas: ${atlasPath}`);
            console.log(`   🦴 骨架: ${skeletonPath}`);
            console.log(`   🎭 動畫: ${options.animation||'初始姿勢'}`);
            console.log(`   👔 皮膚: ${options.skin}`);
            console.log(`   📏 縮放: ${scale}x`);
            console.log(`   💾 已保存到: ${path.resolve(options.output)}`);
        } catch(error) {
            console.error(`❌ 渲染失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 骨架動畫工作流程指令
program
    .command('skeleton-workflow')
    .description('完整的骨架工作流程：載入 Atlas → 載入骨架 → 渲染動畫第一幀')
    .argument('<atlas-path>','Atlas 檔案路徑')
    .argument('<skeleton-path>','骨架 JSON 檔案路徑')
    .option('--animation <name>','動畫名稱（可選）')
    .option('--skin <name>','皮膚名稱','default')
    .option('--scale <number>','縮放比例','1.0')
    .option('-o, --output <path>','輸出路徑','./spine-skeleton-output')
    .action(async (atlasPath,skeletonPath,options) => {
        try {
            console.log('🚀 開始骨架動畫工作流程...\n');

            // 步驟 1: 載入 Atlas
            console.log('步驟 1: 載入 Atlas');
            const atlasName=await manager.loadAtlas(atlasPath);

            // 步驟 2: 載入骨架
            console.log('\n步驟 2: 載入骨架');
            const skeletonName=await manager.loadSkeletonJson(skeletonPath,atlasName);

            // 步驟 3: 創建輸出目錄
            await fs.mkdir(options.output,{ recursive: true });
            const regionsDir=path.join(options.output,'regions');
            await fs.mkdir(regionsDir,{ recursive: true });

            // 步驟 4: 提取所有區域
            console.log('\n步驟 3: 批量提取區域紋理');
            const regionTextures=await manager.extractAllRegionTextures(atlasName);

            for(const [regionName,data] of regionTextures) {
                const outputPath=path.join(regionsDir,`${regionName}.png`);
                await fs.writeFile(outputPath,data.buffer);
            }
            console.log(`💾 已提取 ${regionTextures.size} 個區域到: ${regionsDir}`);

            // 步驟 5: 渲染動畫第一幀
            console.log('\n步驟 4: 渲染骨架動畫第一幀');
            const skeletonContent=await fs.readFile(skeletonPath,'utf-8');
            const skeletonData=JSON.parse(skeletonContent);

            const scale=parseFloat(options.scale);
            const canvas=await manager.renderSkeletonFirstFrame(
                atlasName,
                skeletonData,
                options.animation,
                options.skin,
                scale
            );

            const skeletonImagePath=path.join(options.output,'skeleton-first-frame.png');
            const buffer=canvas.toBuffer('image/png');
            await fs.writeFile(skeletonImagePath,buffer);

            console.log(`\n🎉 骨架工作流程完成！`);
            console.log(`   📁 Atlas: ${atlasPath}`);
            console.log(`   🦴 骨架: ${skeletonPath}`);
            console.log(`   🎭 動畫: ${options.animation||'初始姿勢'}`);
            console.log(`   👔 皮膚: ${options.skin}`);
            console.log(`   📏 縮放: ${scale}x`);
            console.log(`   ✂️ 提取了 ${regionTextures.size} 個區域`);
            console.log(`   🎨 骨架圖像: ${skeletonImagePath}`);
            console.log(`   📁 輸出目錄: ${path.resolve(options.output)}`);
        } catch(error) {
            console.error(`❌ 骨架工作流程失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 改進的骨架渲染指令
program
    .command('render-skeleton-improved')
    .description('使用改進方法渲染骨架動畫第一幀（正確處理骨骼變換）')
    .argument('<atlas-path>','Atlas 檔案路徑')
    .argument('<skeleton-path>','骨架 JSON 檔案路徑')
    .option('--animation <name>','動畫名稱')
    .option('--skin <name>','皮膚名稱','default')
    .option('--scale <number>','縮放比例','1.0')
    .option('-o, --output <path>','輸出檔案路徑','./skeleton-improved.png')
    .action(async (atlasPath,skeletonPath,options) => {
        try {
            console.log('🚀 開始改進版骨架渲染工作流程...\n');

            // 步驟 1: 載入 Atlas
            console.log('步驟 1: 載入 Atlas');
            const atlasName=await manager.loadAtlas(atlasPath);

            // 步驟 2: 讀取骨架檔案
            console.log('\n步驟 2: 讀取骨架資料');
            const skeletonContent=JSON.parse(await fs.readFile(skeletonPath,'utf-8'));
            console.log(`📊 骨架包含 ${skeletonContent.bones?.length||0} 個骨骼`);
            console.log(`📊 骨架包含 ${skeletonContent.slots?.length||0} 個插槽`);
            if(skeletonContent.animations) {
                console.log(`📊 可用動畫: ${Object.keys(skeletonContent.animations).slice(0,5).join(', ')}${Object.keys(skeletonContent.animations).length>5? '...':''}`);
            }

            // 步驟 3: 渲染骨架
            console.log('\n步驟 3: 改進版骨架渲染');
            const scale=parseFloat(options.scale);
            const canvas=await manager.renderSkeletonWithBones(
                atlasName,
                skeletonContent,
                options.animation,
                options.skin,
                scale
            );

            // 步驟 4: 保存結果
            console.log('\n步驟 4: 保存渲染結果');
            const buffer=canvas.toBuffer('image/png');
            await fs.writeFile(options.output,buffer);

            console.log(`\n🎉 改進版骨架渲染完成！`);
            console.log(`   📁 Atlas: ${atlasPath}`);
            console.log(`   🦴 骨架: ${skeletonPath}`);
            console.log(`   👔 皮膚: ${options.skin}`);
            console.log(`   🎭 動畫: ${options.animation||'初始姿勢'}`);
            console.log(`   📏 縮放: ${scale}x`);
            console.log(`   💾 已保存到: ${path.resolve(options.output)}`);
        } catch(error) {
            console.error(`❌ 改進版骨架渲染失敗: ${error.message}`);
            process.exit(1);
        }
    });

// 使用官方 Spine Runtime 渲染骨架第一幀
program
    .command('render-spine-official')
    .description('使用官方 Spine Runtime 渲染骨架動畫第一幀')
    .argument('<atlas-path>','Atlas 檔案路徑')
    .argument('<skeleton-path>','骨架 JSON 檔案路徑')
    .option('--animation <name>','動畫名稱')
    .option('--skin <name>','皮膚名稱','default')
    .option('--scale <number>','縮放比例','1.0')
    .option('-o, --output <path>','輸出檔案路徑','./spine-runtime-output.png')
    .action(async (atlasPath,skeletonPath,options) => {
        console.log('🚀 開始使用官方 Spine Runtime 渲染...\n');

        // 步驟 1: 載入 Atlas
        console.log('步驟 1: 載入 Atlas');
        const atlasName=await manager.loadAtlas(atlasPath);


        // 步驟 2: 讀取骨架檔案
        console.log('\n步驟 2: 讀取骨架檔案');
        const skeletonContent=await fs.readFile(skeletonPath,"utf-8");
        const skeletonData=JSON.parse(skeletonContent);
        console.log(skeletonData);


        // 步驟 3: 渲染
        console.log('\n步驟 3: 使用官方 Runtime 渲染');
        const scale=parseFloat(options.scale);
        const canvas=await manager.renderWithSpineRuntime(
            atlasName,
            skeletonContent,
            options.animation,
            options.skin,
            scale
        );

        // 步驟 4: 保存
        console.log('\n步驟 4: 保存結果');
        let out_dir=options.output;
        if(path.extname(options.output)) {
            out_dir=path.dirname(options.output);
        }
        // 如果目錄不存在則自動創建
        console.log('\ncreate dir...');
        await fs.mkdir(out_dir, { recursive: true });
        let out_path=path.join(out_dir,(options.animation??"out")+'.png');
        if(typeof canvas==='object'&&canvas.constructor===Object) {
            const ckeys=Object.keys(canvas);
            for(let index=0;index<ckeys.length;index++) {
                let key=ckeys[index];
                console.log(key+': '+canvas[key]);
                const buffer=canvas[key].toBuffer('image/png');
                out_path=path.join(out_dir,key+'.png');
                await fs.writeFile(out_path,buffer);
                console.log(`輸出: ${out_path}`);
            }
        } else {
            const buffer=canvas.toBuffer('image/png');
            await fs.writeFile(out_path,buffer);
        }

        console.log(`\n🎉 官方 Runtime 渲染完成！`);
        console.log(`   📁 Atlas: ${atlasPath}`);
        console.log(`   🦴 骨架: ${skeletonPath}`);
        console.log(`   🎭 動畫: ${options.animation||'初始姿勢'}`);
        console.log(`   👔 皮膚: ${options.skin}`);
        console.log(`   📏 縮放: ${scale}x`);
        console.log(`   💾 輸出: ${path.resolve(options.output)}`);

    });

// 解析命令列參數
program.parse();
