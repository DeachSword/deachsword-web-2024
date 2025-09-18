#!/usr/bin/env node

import { Command } from 'commander';
import path from 'path';
import fs from 'fs/promises';
import SpineResourceManager from '../lib/SpineResourceManager.js';

const program = new Command();
const resourceManager = new SpineResourceManager();

// 全局選項
program
    .name('spine-cli')
    .description('Spine Atlas 和紋理管理指令工具')
    .version('1.0.0');

/**
 * 解析 Atlas 指令
 */
program
    .command('parse-atlas')
    .description('解析 Atlas 檔案')
    .argument('<atlas-path>', 'Atlas 檔案路徑')
    .option('-v, --verbose', '顯示詳細資訊')
    .action(async (atlasPath, options) => {
        try {
            console.log('🎯 開始解析 Atlas 檔案...');
            
            const resolvedPath = path.resolve(atlasPath);
            const atlas = await resourceManager.parseAtlasFile(resolvedPath);
            
            if (options.verbose) {
                console.log('\n📊 Atlas 詳細資訊:');
                console.log(JSON.stringify(atlas, null, 2));
            }
            
            // 自動載入相關的紋理檔案
            for (const page of atlas.pages) {
                try {
                    await resourceManager.loadTexture(page.path);
                } catch (error) {
                    console.warn(`⚠️ 無法載入紋理: ${page.name} - ${error.message}`);
                }
            }
            
            console.log('\n🎉 Atlas 解析完成！');
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 載入紋理指令
 */
program
    .command('load-texture')
    .description('載入紋理檔案')
    .argument('<texture-path>', '紋理檔案路徑')
    .action(async (texturePath) => {
        try {
            console.log('🖼️ 載入紋理檔案...');
            
            const resolvedPath = path.resolve(texturePath);
            await resourceManager.loadTexture(resolvedPath);
            
            console.log('✅ 紋理載入完成！');
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 提取區域指令
 */
program
    .command('extract-region')
    .description('提取特定區域紋理')
    .argument('<atlas-name>', 'Atlas 名稱')
    .argument('<region-name>', '區域名稱')
    .option('-o, --output <path>', '輸出檔案路徑')
    .action(async (atlasName, regionName, options) => {
        try {
            console.log(`✂️ 提取區域紋理: ${regionName}`);
            
            const canvas = await resourceManager.extractRegionTexture(regionName, atlasName);
            
            if (options.output) {
                const outputPath = path.resolve(options.output);
                await resourceManager.saveRegionTexture(regionName, atlasName, outputPath);
            } else {
                console.log(`📏 區域大小: ${canvas.width}x${canvas.height}`);
            }
            
            console.log('✅ 區域提取完成！');
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 批量提取指令
 */
program
    .command('extract-all')
    .description('批量提取所有區域紋理')
    .argument('<atlas-name>', 'Atlas 名稱')
    .option('-d, --dir <directory>', '輸出目錄', './extracted-regions')
    .action(async (atlasName, options) => {
        try {
            console.log(`🎯 批量提取區域紋理: ${atlasName}`);
            
            const outputDir = path.resolve(options.dir);
            
            // 確保輸出目錄存在
            try {
                await fs.mkdir(outputDir, { recursive: true });
            } catch (error) {
                // 目錄已存在
            }
            
            const regionTextures = await resourceManager.extractAllRegionTextures(atlasName);
            
            // 保存所有區域紋理
            for (const [regionName, data] of regionTextures) {
                const outputPath = path.join(outputDir, `${regionName}.png`);
                await fs.writeFile(outputPath, data.buffer);
                console.log(`💾 已保存: ${outputPath}`);
            }
            
            console.log(`✅ 批量提取完成！共 ${regionTextures.size} 個區域保存到 ${outputDir}`);
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 資訊查詢指令
 */
program
    .command('info')
    .description('顯示 Atlas 資訊')
    .argument('[atlas-name]', 'Atlas 名稱（可選）')
    .action(async (atlasName) => {
        try {
            if (atlasName) {
                const info = resourceManager.getAtlasInfo(atlasName);
                if (info) {
                    console.log(`📋 Atlas 資訊: ${atlasName}`);
                    console.log(`   頁數: ${info.pageCount}`);
                    console.log(`   區域數: ${info.regionCount}`);
                    console.log('\n📄 頁面:');
                    info.pages.forEach(page => {
                        console.log(`   - ${page.name} (${page.size.width}x${page.size.height})`);
                    });
                    console.log('\n🎯 區域:');
                    info.regions.forEach(region => {
                        console.log(`   - ${region.name} (${region.size.width}x${region.size.height})`);
                    });
                } else {
                    console.log(`❌ Atlas 不存在: ${atlasName}`);
                }
            } else {
                const resources = resourceManager.listResources();
                console.log('📊 已載入的資源:');
                console.log(`   Atlas: ${resources.atlases.length} 個`);
                console.log(`   紋理: ${resources.textures.length} 個`);
                console.log(`   區域: ${resources.regions.length} 個`);
                
                if (resources.atlases.length > 0) {
                    console.log('\n📚 Atlas 列表:');
                    resources.atlases.forEach(name => console.log(`   - ${name}`));
                }
            }
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 工作流程指令
 */
program
    .command('workflow')
    .description('完整工作流程：解析 Atlas 並提取所有區域')
    .argument('<atlas-path>', 'Atlas 檔案路徑')
    .option('-d, --dir <directory>', '輸出目錄', './extracted-regions')
    .option('-v, --verbose', '顯示詳細資訊')
    .action(async (atlasPath, options) => {
        try {
            console.log('🚀 開始完整工作流程...\n');
            
            // 1. 解析 Atlas
            console.log('步驟 1: 解析 Atlas 檔案');
            const resolvedPath = path.resolve(atlasPath);
            const atlas = await resourceManager.parseAtlasFile(resolvedPath);
            const atlasName = path.basename(atlasPath, '.atlas');
            
            // 2. 載入紋理
            console.log('\n步驟 2: 載入相關紋理');
            for (const page of atlas.pages) {
                try {
                    await resourceManager.loadTexture(page.path);
                } catch (error) {
                    console.warn(`⚠️ 無法載入紋理: ${page.name} - ${error.message}`);
                }
            }
            
            // 3. 創建輸出目錄
            console.log('\n步驟 3: 準備輸出目錄');
            const outputDir = path.resolve(options.dir);
            await fs.mkdir(outputDir, { recursive: true });
            console.log(`📁 輸出目錄: ${outputDir}`);
            
            // 4. 批量提取區域
            console.log('\n步驟 4: 批量提取區域紋理');
            const regionTextures = await resourceManager.extractAllRegionTextures(atlasName);
            
            // 5. 保存所有區域
            console.log('\n步驟 5: 保存區域紋理');
            for (const [regionName, data] of regionTextures) {
                const outputPath = path.join(outputDir, `${regionName}.png`);
                await fs.writeFile(outputPath, data.buffer);
                if (options.verbose) {
                    console.log(`💾 已保存: ${regionName}.png (${data.region.size.width}x${data.region.size.height})`);
                }
            }
            
            console.log(`\n🎉 工作流程完成！`);
            console.log(`   📊 處理了 ${atlas.pages.length} 個紋理頁`);
            console.log(`   ✂️ 提取了 ${regionTextures.size} 個區域`);
            console.log(`   📁 保存到: ${outputDir}`);
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 清理指令
 */
program
    .command('clear')
    .description('清理所有載入的資源')
    .action(() => {
        resourceManager.clear();
        console.log('✅ 資源已清理');
    });

/**
 * 創建自定義 Atlas 指令
 */
program
    .command('create-atlas')
    .description('從指定的紋理創建 Atlas 檔案')
    .argument('<texture-path>', '紋理檔案路徑')
    .option('-o, --output <path>', '輸出 Atlas 檔案路徑', './custom.atlas')
    .option('-n, --name <name>', 'Atlas 名稱', 'custom')
    .option('--regions <regions>', '區域定義 JSON 檔案路徑')
    .action(async (texturePath, options) => {
        try {
            console.log('🛠️ 創建自定義 Atlas...');
            
            const resolvedTexturePath = path.resolve(texturePath);
            const outputPath = path.resolve(options.output);
            
            // 載入紋理以獲取尺寸
            const texture = await resourceManager.loadTexture(resolvedTexturePath);
            
            let regions = [];
            if (options.regions) {
                const regionsContent = await fs.readFile(path.resolve(options.regions), 'utf-8');
                regions = JSON.parse(regionsContent);
            } else {
                // 如果沒有提供區域定義，創建一個全圖區域
                regions = [{
                    name: 'full_texture',
                    x: 0,
                    y: 0,
                    width: texture.width,
                    height: texture.height
                }];
            }
            
            // 生成 Atlas 內容
            let atlasContent = '';
            atlasContent += `${path.basename(texturePath)}\n`;
            atlasContent += `size: ${texture.width},${texture.height}\n`;
            atlasContent += `format: RGBA8888\n`;
            atlasContent += `filter: Linear,Linear\n`;
            atlasContent += `repeat: none\n`;
            
            regions.forEach(region => {
                atlasContent += `${region.name}\n`;
                atlasContent += `  rotate: false\n`;
                atlasContent += `  xy: ${region.x}, ${region.y}\n`;
                atlasContent += `  size: ${region.width}, ${region.height}\n`;
                atlasContent += `  orig: ${region.width}, ${region.height}\n`;
                atlasContent += `  offset: 0, 0\n`;
                atlasContent += `  index: -1\n`;
            });
            
            await fs.writeFile(outputPath, atlasContent);
            
            console.log(`✅ Atlas 檔案已創建: ${outputPath}`);
            console.log(`   紋理: ${path.basename(texturePath)} (${texture.width}x${texture.height})`);
            console.log(`   區域數: ${regions.length}`);
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 自定義工作流程指令
 */
program
    .command('extract')
    .description('提取資源')
    .option('-a, --atlas <path>', 'Atlas 檔案路徑')
    .option('-t, --texture <path>', '自定義紋理檔案路徑')
    .option('-r, --bin <path>', '區域定義 JSON 檔案路徑')
    .option('-o, --output <path>', '輸出 Atlas 檔案路徑', './custom.atlas')
    .option('-v, --verbose', '顯示詳細資訊')
    .action(async (options) => {
        try {
            console.log('🚀 開始自定義工作流程...\n');
            
            let atlasPath=options.atlas,
                texturePath=options.texture,
                binPath=options.bin;
            
            // 步驟 1: 檢查或創建 Atlas
            if (!atlasPath) {
                throw new Error('未提供 Atlas 檔案路徑');
            } else {
                console.log('步驟 1: 使用現有 Atlas 檔案');
                atlasPath = path.resolve(atlasPath);
                console.log(`   Atlas 路徑: ${atlasPath}`);
            }
            
            // 步驟 2: 解析 Atlas
            console.log('\n步驟 2: 解析 Atlas 檔案');
            let atlasName = await resourceManager.parseAtlasFile(atlasPath, binPath);
            await resourceManager.loadTexture(options.texture);
            
            // 步驟 3: 載入紋理
            if (!options.texture) {
                throw new Error('未提供紋理檔案路徑');
            } else {
                console.log('\n步驟 3: 載入紋理');
                texturePath = path.resolve(options.texture);
                await resourceManager.loadTexture(texturePath);
            }
            
            // 步驟 4: 創建輸出目錄
            console.log('\n步驟 4: 準備輸出目錄');
            if (!options.output) {
                throw new Error('未提供輸出資料夾路徑');
            }
            const outputDir = path.resolve(options.output);
            await fs.mkdir(outputDir, { recursive: true });
            console.log(`   輸出目錄: ${outputDir}`);
            
            // 步驟 5: 批量提取區域
            console.log('\n步驟 5: 批量提取區域紋理');
            const regionTextures = await resourceManager.extractAllRegionTextures(atlasName);
            
            // 步驟 6: 保存所有區域
            console.log('\n步驟 6: 保存區域紋理');
            for (const [regionName, data] of regionTextures) {
                const outputPath = path.join(outputDir, `${regionName}.png`);
                await fs.writeFile(outputPath, data.buffer);
                if (options.verbose) {
                    console.log(`   💾 已保存: ${regionName}.png (${data.region.size.width}x${data.region.size.height})`);
                } else {
                    console.log(`   💾 已保存: ${regionName}.png`);
                }
            }
            
            const atlas = resourceManager.atlases.get(atlasName);
            console.log(`\n🎉 自定義工作流程完成！`);
            console.log(`   📁 您的紋理: ${path.basename(texturePath)}`);
            console.log(`   📊 處理了 ${atlas.pages.length} 個紋理頁`);
            console.log(`   ✂️ 提取了 ${regionTextures.size} 個區域`);
            console.log(`   📁 保存到: ${outputDir}`);
            
        } catch (error) {
            console.error(`❌ 錯誤: ${error.message}`);
            process.exit(1);
        }
    });

/**
 * 調試指令
 */
program
    .command('debug')
    .description('調試區域資訊和紋理邊界')
    .option('-a, --atlas <path>', 'Atlas 檔案路徑')
    .option('-t, --texture <path>', '自定義紋理檔案路徑')
    .option('-r, --regions <path>', '區域定義 JSON 檔案路徑')
    .argument('[region-name]', '區域名稱（可選，不提供則顯示所有區域）')
    .action(async (regionName, options) => {
        try {
            let atlas;
            let atlasName;

            // 如果提供了自定義紋理和區域定義，使用新的解析方法
            if (options.texture && options.regions) {
                console.log('🛠️ 使用自定義紋理和區域定義...');
                
                const resolvedTexturePath = path.resolve(options.texture);
                const texture = await resourceManager.loadTexture(resolvedTexturePath);
                
                // 讀取區域定義 JSON
                const regionsContent = await fs.readFile(path.resolve(options.regions), 'utf-8');
                const regionsData = JSON.parse(regionsContent);
                const regions = regionsData.regions || regionsData; // 支援兩種格式
                console.log(`   載入區域定義: ${regions.length} 個區域`);
                
                // 使用新的 parseSpineRegionsToAtlas 方法
                atlas = resourceManager.parseSpineRegionsToAtlas(
                    resolvedTexturePath, 
                    regions, 
                    path.dirname(resolvedTexturePath)
                );
                
                // 更新紋理頁面尺寸
                atlas.pages[0].size = { width: texture.width, height: texture.height };
                
                atlasName = path.basename(resolvedTexturePath, path.extname(resolvedTexturePath));
                resourceManager.atlases.set(atlasName, atlas);
                
                console.log(`   Atlas 創建完成: ${atlasName} (${atlas.regions.length} 個區域)`);
                
            } else if (options.atlas) {
                // 使用現有 Atlas 檔案
                atlasPath = path.resolve(options.atlas);
                atlasName = await resourceManager.parseAtlasFile(atlasPath);
                
                // 如果提供了自定義紋理路徑，載入它
                if (options.texture) {
                    await resourceManager.loadTexture(path.resolve(options.texture));
                }
            } else {
                throw new Error('請提供 Atlas 檔案路徑（-a）或自定義紋理和區域定義（-t 和 -r）');
            }
            
            if (regionName) {
                // 調試特定區域
                console.log(`\n🎯 調試區域: ${regionName}`);
                resourceManager.debugRegionInfo(atlasName, regionName);
            } else {
                // 調試所有區域
                const atlas = resourceManager.atlases.get(atlasName);
                if (!atlas) {
                    throw new Error(`Atlas 不存在: ${atlasName}`);
                }
                
                console.log(`\n📋 所有區域調試資訊 (共 ${atlas.regions.length} 個):`);
                
                let validCount = 0;
                let invalidCount = 0;
                
                for (const region of atlas.regions) {
                    try {
                        const debugInfo = resourceManager.debugRegionInfo(region.name, atlasName);
                        const status = debugInfo.withinBounds ? '✅' : '❌';
                        console.log(`   ${status} ${region.name}: ${region.size.width}x${region.size.height} @ (${region.xy.x},${region.xy.y})`);
                        
                        if (debugInfo.withinBounds) {
                            validCount++;
                        } else {
                            invalidCount++;
                            if (options.verbose) {
                                console.log(`      ⚠️ 超出範圍: 需要 (${region.xy.x + region.size.width}, ${region.xy.y + region.size.height})，紋理只有 (${debugInfo.texture.width}, ${debugInfo.texture.height})`);
                            }
                        }
                    } catch (error) {
                        console.log(`   ❌ ${region.name}: 無法調試 - ${error.message}`);
                        invalidCount++;
                    }
                }
                
                console.log(`\n📊 調試總結:`);
                console.log(`   ✅ 有效區域: ${validCount}`);
                console.log(`   ❌ 問題區域: ${invalidCount}`);
                console.log(`   📄 總區域數: ${atlas.regions.length}`);
            }
            
        } catch (error) {
            console.error(`❌ 調試錯誤: ${error.message}`);
            process.exit(1);
        }
    });

// 解析指令行參數
program.parse();

export { resourceManager };
