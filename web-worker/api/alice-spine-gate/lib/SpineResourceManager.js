import fs from 'fs/promises';
import path from 'path';
import { createCanvas, loadImage } from 'canvas';

/**
 * Spine 資源管理器 - 用於解析和管理 Spine Atlas 和紋理
 */
export class SpineResourceManager {
    constructor() {
        this.atlases = new Map(); // 存儲 atlas 資料
        this.textures = new Map(); // 存儲紋理資料
        this.regions = new Map();  // 存儲區域資料
    }

    /**
     * 解析 Atlas 檔案
     * @param {string} atlasPath - Atlas 檔案路徑
     * @returns {Promise<Object>} 解析後的 atlas 資料
     */
    async parseAtlasFile(atlasPath, binPath) {
        try {
            console.log(`📖 正在解析 Atlas 檔案: ${atlasPath}`);
            
            const atlasContent = await fs.readFile(atlasPath, 'utf-8');
            const atlas = await this.parseAtlasContent(atlasContent, path.dirname(atlasPath), binPath);
            
            // 存儲 atlas 資料
            const atlasName = path.basename(atlasPath, '.atlas');
            this.atlases.set(atlasName, atlas);
            
            console.log(`✅ Atlas 解析完成: ${atlasName}`);
            console.log(`   - 紋理頁數: ${atlas.pages.length}`);
            console.log(`   - 區域數量: ${atlas.regions.length}`);
            
            return atlasName;
        } catch (error) {
            console.error(`❌ 解析 Atlas 檔案失敗: ${error.message}`);
            throw error;
        }
    }

    /**
     * 解析 Atlas 內容
     * @param {string} content - Atlas 檔案內容或 JSON 字串
     * @param {string} basePath - 基礎路徑
     * @param {string|null} texturePath - 可選的紋理路徑（當 content 為 JSON 時）
     * @returns {Object} 解析後的 atlas 資料
     */
    async parseAtlasContent(atlasContent, basePath, binPath = null) {
        const binContent = await fs.readFile(binPath, 'utf-8');
        return this.parseSpine41JsonToAtlas(binContent, basePath, atlasContent);
        throw new Error('無法識別的 Atlas 格式');
        // 傳統 atlas 格式解析
        console.log('🔍 使用傳統 atlas 格式解析...');
        const lines = atlasContent.split('\n').map(line => line.trim()).filter(line => line);
        const atlas = {
            pages: [],
            regions: []
        };

        let currentPage = null;
        let currentRegion = null;
        let i = 0;

        while (i < lines.length) {
            const line = lines[i];

            // 檢查是否為新的紋理頁
            if (!line.includes(':') && line.endsWith('.png')) {
                currentPage = {
                    name: line,
                    path: path.join(basePath, line),
                    size: { width: 0, height: 0 },
                    format: 'RGBA8888',
                    filter: { min: 'Linear', mag: 'Linear' },
                    repeat: 'none'
                };
                atlas.pages.push(currentPage);
                i++;
                
                // 解析頁面屬性
                while (i < lines.length && lines[i].includes(':')) {
                    const [key, value] = lines[i].split(':').map(s => s.trim());
                    switch (key) {
                        case 'size':
                            const [width, height] = value.split(',').map(s => parseInt(s.trim()));
                            currentPage.size = { width, height };
                            break;
                        case 'format':
                            currentPage.format = value;
                            break;
                        case 'filter':
                            const [min, mag] = value.split(',').map(s => s.trim());
                            currentPage.filter = { min, mag };
                            break;
                        case 'repeat':
                            currentPage.repeat = value;
                            break;
                    }
                    i++;
                }
            }
            // 檢查是否為新的區域
            else if (!line.includes(':') && currentPage) {
                currentRegion = {
                    name: line,
                    page: currentPage.name,
                    rotate: false,
                    xy: { x: 0, y: 0 },
                    size: { width: 0, height: 0 },
                    orig: { width: 0, height: 0 },
                    offset: { x: 0, y: 0 },
                    index: -1
                };
                atlas.regions.push(currentRegion);
                i++;
                
                // 解析區域屬性
                while (i < lines.length && lines[i].includes(':')) {
                    const [key, value] = lines[i].split(':').map(s => s.trim());
                    switch (key) {
                        case 'rotate':
                            currentRegion.rotate = value === 'true';
                            break;
                        case 'xy':
                            const [x, y] = value.split(',').map(s => parseInt(s.trim()));
                            currentRegion.xy = { x, y };
                            break;
                        case 'size':
                            const [width, height] = value.split(',').map(s => parseInt(s.trim()));
                            currentRegion.size = { width, height };
                            break;
                        case 'orig':
                            const [origW, origH] = value.split(',').map(s => parseInt(s.trim()));
                            currentRegion.orig = { width: origW, height: origH };
                            break;
                        case 'offset':
                            const [offsetX, offsetY] = value.split(',').map(s => parseInt(s.trim()));
                            currentRegion.offset = { x: offsetX, y: offsetY };
                            break;
                        case 'index':
                            currentRegion.index = parseInt(value);
                            break;
                    }
                    i++;
                }
            } else {
                i++;
            }
        }

        return atlas;
    }

    /**
     * 載入紋理圖片
     * @param {string} texturePath - 紋理檔案路徑
     * @returns {Promise<Object>} 載入的紋理資料
     */
    async loadTexture(texturePath) {
        try {
            console.log(`🖼️ 正在載入紋理: ${texturePath}`);
            
            const image = await loadImage(texturePath);
            
            // 創建一個新的 Canvas 來確保圖像格式兼容性
            const canvas = createCanvas(image.width, image.height);
            const ctx = canvas.getContext('2d');
            
            // 設置高品質渲染
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';
            
            // 將原始圖像繪製到 Canvas 上，確保格式一致性
            ctx.drawImage(image, 0, 0);
            
            const texture = {
                name: path.basename(texturePath),
                path: texturePath,
                image: image,
                canvas: canvas, // 添加 canvas 版本
                width: image.width,
                height: image.height
            };
            
            this.textures.set(texture.name, texture);
            
            console.log(`✅ 紋理載入完成: ${texture.name} (${texture.width}x${texture.height})`);
            return texture;
        } catch (error) {
            console.error(`❌ 載入紋理失敗: ${error.message}`);
            throw error;
        }
    }

    /**
     * 提取區域紋理
     * @param {string} regionName - 區域名稱
     * @param {string} atlasName - Atlas 名稱
     * @returns {Promise<Canvas>} 提取的區域 Canvas
     */
    async extractRegionTexture(regionName, atlasName) {
        const atlas = this.atlases.get(atlasName);
        if (!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        const region = atlas.regions.find(r => r.name === regionName);
        if (!region) {
            throw new Error(`區域不存在: ${regionName}`);
        }

        const texture = this.textures.get(region.page);
        if (!texture) {
            throw new Error(`紋理不存在: ${region.page}`);
        }

        console.log(`✂️ 提取區域紋理: ${regionName}`);
        console.log(region);
        

        try {
            // 驗證區域邊界
            if (region.xy.x < 0 || region.xy.y < 0 || 
                region.xy.x + region.size.width > texture.width ||
                region.xy.y + region.size.height > texture.height) {
                throw new Error(`區域邊界超出紋理範圍: ${regionName} (${region.xy.x},${region.xy.y},${region.size.width},${region.size.height}) vs 紋理 (${texture.width}x${texture.height})`);
            }

            // 確保區域大小有效
            if (region.size.width <= 0 || region.size.height <= 0) {
                throw new Error(`區域大小無效: ${regionName} (${region.size.width}x${region.size.height})`);
            }

            // 創建新的 Canvas 來存儲提取的區域
            const canvas = createCanvas(region.size.width, region.size.height);
            const ctx = canvas.getContext('2d');

            // 設置高品質渲染
            ctx.imageSmoothingEnabled = true;
            ctx.imageSmoothingQuality = 'high';

            // 清除畫布，確保透明背景
            ctx.clearRect(0, 0, region.size.width, region.size.height);

            // 優先使用 Canvas 版本的圖像，避免表面類型問題
            let sourceImage;
            if (texture.canvas) {
                sourceImage = texture.canvas;
                console.log(`   使用 Canvas 版本提取: ${regionName}`);
            } else {
                // 如果沒有 Canvas 版本，創建一個臨時的
                const tempCanvas = createCanvas(texture.width, texture.height);
                const tempCtx = tempCanvas.getContext('2d');
                tempCtx.drawImage(texture.image, 0, 0);
                sourceImage = tempCanvas;
                console.log(`   創建臨時 Canvas 提取: ${regionName}`);
            }
            
            // 從原始紋理中提取區域
            ctx.drawImage(
                sourceImage,
                region.xy.x, region.xy.y, region.size.width, region.size.height,
                0, 0, region.size.width, region.size.height
            );

            // 驗證 Canvas 內容不為空
            const imageData = ctx.getImageData(0, 0, region.size.width, region.size.height);
            const hasData = imageData.data.some(value => value !== 0);
            if (!hasData) {
                console.warn(`⚠️ 區域 ${regionName} 似乎為空白`);
            }

            return canvas;
        } catch (error) {
            console.error(`提取區域紋理時發生詳細錯誤 ${regionName}:`, error);
            
            // 嘗試備用方法：使用 getImageData
            try {
                console.log(`🔄 嘗試備用提取方法: ${regionName}`);
                
                const canvas = createCanvas(region.size.width, region.size.height);
                const ctx = canvas.getContext('2d');
                
                // 先將整個紋理繪製到臨時 Canvas
                const tempCanvas = createCanvas(texture.width, texture.height);
                const tempCtx = tempCanvas.getContext('2d');
                tempCtx.drawImage(texture.image, 0, 0);
                
                // 獲取區域的圖像數據
                const imageData = tempCtx.getImageData(
                    region.xy.x, region.xy.y, 
                    region.size.width, region.size.height
                );
                
                // 將圖像數據放到結果 Canvas
                ctx.putImageData(imageData, 0, 0);
                
                console.log(`✅ 備用方法成功提取: ${regionName}`);
                return canvas;
            } catch (backupError) {
                console.error(`備用方法也失敗: ${backupError.message}`);
                throw new Error(`無法提取區域 ${regionName}: ${error.message}`);
            }
        }
    }

    /**
     * 批量提取所有區域紋理
     * @param {string} atlasName - Atlas 名稱
     * @returns {Promise<Map>} 所有提取的區域紋理
     */
    async extractAllRegionTextures(atlasName) {
        const atlas = this.atlases.get(atlasName);
        if (!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        console.log(`🎯 批量提取區域紋理: ${atlasName}`);
        const regionTextures = new Map();
        let successCount = 0;
        let failureCount = 0;

        for (const region of atlas.regions) {
            try {
                const canvas = await this.extractRegionTexture(region.name, atlasName);
                
                // 更安全的 buffer 生成方式
                let buffer;
                try {
                    // 檢查 Canvas 是否有有效內容
                    if (canvas.width <= 0 || canvas.height <= 0) {
                        throw new Error(`Canvas 尺寸無效: ${canvas.width}x${canvas.height}`);
                    }
                    
                    // 嘗試生成 PNG buffer
                    buffer = canvas.toBuffer('image/png');
                    
                    // 檢查 buffer 是否有效
                    if (!buffer || buffer.length === 0) {
                        throw new Error('PNG buffer 為空');
                    }
                    
                } catch (bufferError) {
                    console.warn(`⚠️ PNG buffer 生成失敗，嘗試替代方案: ${region.name} - ${bufferError.message}`);
                    
                    try {
                        // 嘗試重新創建 Canvas 並生成 buffer
                        const ctx = canvas.getContext('2d');
                        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                        
                        const newCanvas = createCanvas(canvas.width, canvas.height);
                        const newCtx = newCanvas.getContext('2d');
                        newCtx.putImageData(imageData, 0, 0);
                        
                        buffer = newCanvas.toBuffer('image/png');
                        console.log(`✅ 替代方案成功: ${region.name}`);
                        
                    } catch (altError) {
                        console.warn(`⚠️ 替代方案也失敗，使用錯誤佔位符: ${region.name} - ${altError.message}`);
                        
                        // 創建錯誤佔位符
                        const errorCanvas = createCanvas(Math.max(region.size.width, 64), Math.max(region.size.height, 64));
                        const errorCtx = errorCanvas.getContext('2d');
                        
                        // 繪製錯誤指示
                        errorCtx.fillStyle = '#ff0000';
                        errorCtx.fillRect(0, 0, errorCanvas.width, errorCanvas.height);
                        errorCtx.fillStyle = '#ffffff';
                        errorCtx.font = '16px Arial';
                        errorCtx.textAlign = 'center';
                        errorCtx.textBaseline = 'middle';
                        errorCtx.fillText('ERROR', errorCanvas.width / 2, errorCanvas.height / 2);
                        
                        buffer = errorCanvas.toBuffer('image/png');
                    }
                }
                
                regionTextures.set(region.name, {
                    canvas: canvas,
                    region: region,
                    buffer: buffer
                });
                
                this.regions.set(`${atlasName}:${region.name}`, {
                    canvas: canvas,
                    region: region
                });
                
                successCount++;
                
            } catch (error) {
                console.error(`❌ 提取區域紋理失敗 ${region.name}: ${error.message}`);
                failureCount++;
                
                // 創建一個錯誤佔位符區域
                try {
                    const errorCanvas = createCanvas(Math.max(region.size.width || 64, 64), Math.max(region.size.height || 64, 64));
                    const errorCtx = errorCanvas.getContext('2d');
                    
                    // 繪製錯誤指示
                    errorCtx.fillStyle = '#ff0000';
                    errorCtx.fillRect(0, 0, errorCanvas.width, errorCanvas.height);
                    errorCtx.fillStyle = '#ffffff';
                    errorCtx.font = '16px Arial';
                    errorCtx.textAlign = 'center';
                    errorCtx.textBaseline = 'middle';
                    errorCtx.fillText('ERROR', errorCanvas.width / 2, errorCanvas.height / 2);
                    
                    regionTextures.set(`${region.name}_ERROR`, {
                        canvas: errorCanvas,
                        region: region,
                        buffer: errorCanvas.toBuffer('image/png')
                    });
                } catch (errorCanvasError) {
                    console.error(`無法創建錯誤佔位符: ${errorCanvasError.message}`);
                }
            }
        }

        console.log(`✅ 批量提取完成: 成功 ${successCount} 個，失敗 ${failureCount} 個，共 ${regionTextures.size} 個區域`);
        return regionTextures;
    }

    /**
     * 保存區域紋理到檔案
     * @param {string} regionName - 區域名稱
     * @param {string} atlasName - Atlas 名稱
     * @param {string} outputPath - 輸出路徑
     */
    async saveRegionTexture(regionName, atlasName, outputPath) {
        const regionKey = `${atlasName}:${regionName}`;
        const regionData = this.regions.get(regionKey);
        
        if (!regionData) {
            throw new Error(`區域紋理不存在: ${regionKey}`);
        }

        const buffer = regionData.canvas.toBuffer('image/png');
        await fs.writeFile(outputPath, buffer);
        
        console.log(`💾 區域紋理已保存: ${outputPath}`);
    }

    /**
     * 獲取 Atlas 資訊
     * @param {string} atlasName - Atlas 名稱
     * @returns {Object} Atlas 資訊
     */
    getAtlasInfo(atlasName) {
        const atlas = this.atlases.get(atlasName);
        if (!atlas) {
            return null;
        }

        return {
            name: atlasName,
            pageCount: atlas.pages.length,
            regionCount: atlas.regions.length,
            pages: atlas.pages.map(page => ({
                name: page.name,
                size: page.size,
                format: page.format
            })),
            regions: atlas.regions.map(region => ({
                name: region.name,
                size: region.size,
                position: region.xy
            }))
        };
    }

    /**
     * 列出所有載入的資源
     * @returns {Object} 資源列表
     */
    listResources() {
        return {
            atlases: Array.from(this.atlases.keys()),
            textures: Array.from(this.textures.keys()),
            regions: Array.from(this.regions.keys())
        };
    }

    /**
     * 清理資源
     */
    clear() {
        this.atlases.clear();
        this.textures.clear();
        this.regions.clear();
        console.log('🗑️ 資源已清理');
    }

    /**
     * 調試區域資訊
     * @param {string} regionName - 區域名稱
     * @param {string} atlasName - Atlas 名稱
     * @returns {Object|null} 調試資訊對象
     */
    debugRegionInfo(regionName, atlasName) {
        const atlas = this.atlases.get(atlasName);
        if (!atlas) {
            console.log(`❌ Atlas 不存在: ${atlasName}`);
            return null;
        }

        const region = atlas.regions.find(r => r.name === regionName);
        if (!region) {
            console.log(`❌ 區域不存在: ${regionName}`);
            return null;
        }

        const texture = this.textures.get(region.page);
        if (!texture) {
            console.log(`❌ 紋理不存在: ${region.page}`);
            return null;
        }

        // 檢查邊界
        const rightEdge = region.xy.x + region.size.width;
        const bottomEdge = region.xy.y + region.size.height;
        const withinBounds = rightEdge <= texture.width && bottomEdge <= texture.height && 
                            region.xy.x >= 0 && region.xy.y >= 0 &&
                            region.size.width > 0 && region.size.height > 0;

        return {
            region: {
                name: region.name,
                page: region.page,
                xy: region.xy,
                size: region.size,
                orig: region.orig,
                offset: region.offset,
                rotate: region.rotate,
                index: region.index
            },
            texture: {
                name: texture.name,
                width: texture.width,
                height: texture.height,
                hasCanvas: !!texture.canvas
            },
            withinBounds: withinBounds,
            boundaries: {
                rightEdge: rightEdge,
                bottomEdge: bottomEdge,
                exceedsRight: rightEdge > texture.width,
                exceedsBottom: bottomEdge > texture.height
            }
        };
    }

    /**
     * 詳細調試區域資訊（控制台輸出版本）
     * @param {string} atlasName - Atlas 名稱
     * @param {string} regionName - 區域名稱（可選）
     */
    debugRegionInfoVerbose(atlasName, regionName = null) {
        const atlas = this.atlases.get(atlasName);
        if (!atlas) {
            console.log(`❌ Atlas 不存在: ${atlasName}`);
            return;
        }

        console.log(`🔍 調試 Atlas: ${atlasName}`);
        console.log(`📄 紋理頁數: ${atlas.pages.length}`);
        console.log(`🎯 區域數量: ${atlas.regions.length}`);

        atlas.pages.forEach((page, index) => {
            console.log(`\n📄 頁面 ${index + 1}: ${page.name}`);
            console.log(`   路徑: ${page.path}`);
            console.log(`   尺寸: ${page.size.width}x${page.size.height}`);
            console.log(`   格式: ${page.format}`);
            
            const texture = this.textures.get(page.name);
            if (texture) {
                console.log(`   ✅ 紋理已載入: ${texture.width}x${texture.height}`);
                console.log(`   有 Canvas: ${texture.canvas ? '是' : '否'}`);
            } else {
                console.log(`   ❌ 紋理未載入`);
            }
        });

        const regionsToShow = regionName 
            ? atlas.regions.filter(r => r.name === regionName)
            : atlas.regions.slice(0, 5); // 只顯示前5個區域

        regionsToShow.forEach((region, index) => {
            console.log(`\n🎯 區域 ${index + 1}: ${region.name}`);
            console.log(`   頁面: ${region.page}`);
            console.log(`   位置: (${region.xy.x}, ${region.xy.y})`);
            console.log(`   尺寸: ${region.size.width}x${region.size.height}`);
            console.log(`   旋轉: ${region.rotate}`);
            
            // 檢查邊界
            const texture = this.textures.get(region.page);
            if (texture) {
                const rightEdge = region.xy.x + region.size.width;
                const bottomEdge = region.xy.y + region.size.height;
                const withinBounds = rightEdge <= texture.width && bottomEdge <= texture.height;
                console.log(`   邊界檢查: ${withinBounds ? '✅ 正常' : '❌ 超出範圍'}`);
                if (!withinBounds) {
                    console.log(`     超出部分: 右邊界 ${rightEdge}/${texture.width}, 下邊界 ${bottomEdge}/${texture.height}`);
                }
            }
        });

        if (atlas.regions.length > 5 && !regionName) {
            console.log(`\n... 還有 ${atlas.regions.length - 5} 個區域 (使用 regionName 參數查看特定區域)`);
        }
    }

    /**
     * 解析 Spine JSON 區域定義並創建 Atlas 內容
     * @param {string} texturePath - 紋理檔案路徑
     * @param {Array} regions - 區域定義陣列
     * @param {string} basePath - 基礎路徑
     * @returns {Object} 解析後的 atlas 資料
     */
    /**
     * 解析 Spine 4.1 JSON 格式到 atlas 結構
     * @param {Object} jsonData - Spine 4.1 JSON 資料
     * @param {string} basePath - 基礎路徑
     * @param {string|null} texturePath - 紋理路徑
     * @returns {Object} atlas 結構
     */
    parseSpine41JsonToAtlas(jsonData, basePath, texturePath = null) {
        const atlas = {
            pages: [],
            regions: []
        };

        // 處理 skins 中的 attachments
        if (jsonData.skins) {
            for (const skinName in jsonData.skins) {
                const skin = jsonData.skins[skinName];
                if (skin.attachments) {
                    for (const slotName in skin.attachments) {
                        const slot = skin.attachments[slotName];
                        for (const attachmentName in slot) {
                            const attachment = slot[attachmentName];
                            
                            // 處理圖片附件
                            if (attachment.type === 'region' || !attachment.type) {
                                // 推斷紋理路徑
                                let textureFile = texturePath;
                                if (!textureFile && attachment.path) {
                                    textureFile = path.join(basePath, attachment.path + '.png');
                                } else if (!textureFile) {
                                    // 嘗試使用預設命名規則
                                    const skeletonName = path.basename(basePath);
                                    textureFile = path.join(basePath, skeletonName + '.png');
                                }

                                // 創建頁面（如果不存在）
                                const textureName = path.basename(textureFile);
                                let page = atlas.pages.find(p => p.name === textureName);
                                if (!page) {
                                    page = {
                                        name: textureName,
                                        path: textureFile,
                                        size: { width: 0, height: 0 },
                                        format: 'RGBA8888',
                                        filter: { min: 'Linear', mag: 'Linear' },
                                        repeat: 'none'
                                    };
                                    atlas.pages.push(page);
                                }

                                // 創建區域
                                const region = {
                                    name: attachmentName,
                                    page: textureName,
                                    rotate: attachment.rotate || false,
                                    xy: { 
                                        x: attachment.x || 0, 
                                        y: attachment.y || 0 
                                    },
                                    size: { 
                                        width: attachment.width || 0, 
                                        height: attachment.height || 0 
                                    },
                                    orig: { 
                                        width: attachment.width || 0,
                                        height: attachment.height || 0
                                    },
                                    offset: { x: 0, y: 0 },
                                    index: -1
                                };
                                atlas.regions.push(region);
                            }
                        }
                    }
                }
            }
        }

        // 處理直接的 regions 陣列（備用處理）
        if (jsonData.regions && Array.isArray(jsonData.regions)) {
            const textureName = texturePath ? path.basename(texturePath) : 'texture.png';
            let page = atlas.pages.find(p => p.name === textureName);
            if (!page && texturePath) {
                page = {
                    name: textureName,
                    path: texturePath,
                    size: { width: 0, height: 0 },
                    format: 'RGBA8888',
                    filter: { min: 'Linear', mag: 'Linear' },
                    repeat: 'none'
                };
                atlas.pages.push(page);
            }

            jsonData.regions.forEach(regionData => {
                const region = {
                    name: regionData.name,
                    page: textureName,
                    rotate: regionData.rotate || false,
                    xy: { 
                        x: regionData.x || 0, 
                        y: regionData.y || 0 
                    },
                    size: { 
                        width: regionData.width || regionData.w || 0, 
                        height: regionData.height || regionData.h || 0 
                    },
                    orig: { 
                        width: regionData.originalWidth || regionData.width || regionData.w || 0,
                        height: regionData.originalHeight || regionData.height || regionData.h || 0
                    },
                    offset: { 
                        x: regionData.offsetX || 0, 
                        y: regionData.offsetY || 0 
                    },
                    index: regionData.index || -1
                };
                atlas.regions.push(region);
            });
        }

        return atlas;
    }

    /**
     * 將自定義區域定義轉換為 atlas 結構
     * @param {string} texturePath - 紋理路徑
     * @param {Array} regions - 區域定義陣列
     * @param {string} basePath - 基礎路徑
     * @returns {Object} atlas 結構
     */
    parseSpineRegionsToAtlas(texturePath, regions, basePath) {
        const atlas = {
            pages: [],
            regions: []
        };

        // 創建紋理頁
        const textureName = path.basename(texturePath);
        const page = {
            name: textureName,
            path: texturePath,
            size: { width: 0, height: 0 }, // 將在載入紋理時更新
            format: 'RGBA8888',
            filter: { min: 'Linear', mag: 'Linear' },
            repeat: 'none'
        };
        atlas.pages.push(page);

        // 處理區域定義
        regions.forEach(regionDef => {
            const region = {
                name: regionDef.name,
                page: textureName,
                rotate: regionDef.rotate || false,
                xy: { 
                    x: regionDef.x || 0, 
                    y: regionDef.y || 0 
                },
                size: { 
                    width: regionDef.width || regionDef.w || 0, 
                    height: regionDef.height || regionDef.h || 0 
                },
                orig: { 
                    width: regionDef.originalWidth || regionDef.orig_width || regionDef.width || regionDef.w || 0,
                    height: regionDef.originalHeight || regionDef.orig_height || regionDef.height || regionDef.h || 0
                },
                offset: { 
                    x: regionDef.offsetX || regionDef.offset_x || 0, 
                    y: regionDef.offsetY || regionDef.offset_y || 0 
                },
                index: regionDef.index || -1
            };
            atlas.regions.push(region);
        });

        return atlas;
    }
}

export default SpineResourceManager;
