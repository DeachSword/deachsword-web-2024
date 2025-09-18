import * as spine from '@esotericsoftware/spine-core';
import * as spineCanvas from '@esotericsoftware/spine-canvas';
import fs from 'fs/promises';
import path from 'path';
import { createCanvas,loadImage } from 'canvas';

const worldVertices=spine.Utils.newFloatArray(8);
/**
 * 現代化的 Spine 資源管理器 - 使用官方 Spine Runtime
 */
export class SpineResourceManager {
    constructor() {
        this.assetManager=new spineCanvas.AssetManager();
        this.atlases=new Map(); // TextureAtlas 物件
        this.skeletons=new Map(); // SkeletonData 物件
        this.textures=new Map(); // 紋理快取
        this.regions=new Map();  // 提取的區域快取
    }

    /**
     * 載入 Atlas 檔案（使用官方 Spine Runtime）
     * @param {string} atlasPath - Atlas 檔案路徑
     * @returns {Promise<string>} Atlas 名稱
     */
    async loadAtlas(atlasPath) {
        try {
            console.log(`📖 正在載入 Atlas: ${atlasPath}`);

            // 讀取 atlas 檔案內容
            const atlasContent=await fs.readFile(atlasPath,'utf-8');
            const basePath=path.dirname(atlasPath);

            // 預先載入所有紋理
            const textureCache=new Map();
            const lines=atlasContent.split('\n');
            for(const line of lines) {
                const trimmedLine=line.trim();
                if(trimmedLine.endsWith('.png')&&!trimmedLine.includes(':')) {
                    const texturePath=path.join(basePath,trimmedLine);
                    const texture=await this.loadTextureForAtlas(texturePath);
                    textureCache.set(trimmedLine,texture);
                }
            }

            // 使用 Spine Runtime 的 TextureAtlas 類別，提供同步的紋理載入器
            const atlas=new spine.TextureAtlas(atlasContent,(imagePath) => {
                const texture=textureCache.get(imagePath);
                if(!texture) {
                    throw new Error(`紋理未找到: ${imagePath}`);
                }
                return texture;
            });

            const atlasName=path.basename(atlasPath,'.atlas');
            this.atlases.set(atlasName,atlas);

            console.log(`✅ Atlas 載入完成: ${atlasName}`);
            console.log(`   - 紋理頁數: ${atlas.pages.length}`);
            console.log(`   - 區域數量: ${atlas.regions.length}`);

            return atlasName;
        } catch(error) {
            console.error(`❌ 載入 Atlas 失敗: ${error.message}`);
            throw error;
        }
    }

    /**
     * 為 Atlas 載入紋理（同步版本）
     * @param {string} imagePath - 圖片路徑
     * @returns {spine.Texture} Spine 紋理物件
     */
    async loadTextureForAtlas(imagePath) {
        try {
            console.log(`🖼️ 載入 Atlas 紋理: ${imagePath}`);

            const image=await loadImage(imagePath);

            // 創建 Canvas 紋理
            const canvas=createCanvas(image.width,image.height);
            const ctx=canvas.getContext('2d');
            ctx.drawImage(image,0,0);

            // 創建 Spine CanvasTexture
            const spineTexture=new spineCanvas.CanvasTexture(canvas);

            // 快取紋理
            const textureName=path.basename(imagePath);
            let unpremultiplyAlpha=function(canvas) {
                const ctx=canvas.getContext('2d');
                const imgData=ctx.getImageData(0,0,canvas.width,canvas.height);
                const data=imgData.data;
                for(let i=0;i<data.length;i+=4) {
                    const alpha=data[i+3];
                    if(alpha===0) continue;
                    data[i]=Math.min(255,(data[i]*255)/alpha);
                    data[i+1]=Math.min(255,(data[i+1]*255)/alpha);
                    data[i+2]=Math.min(255,(data[i+2]*255)/alpha);
                }
                ctx.putImageData(imgData,0,0);
            }
            unpremultiplyAlpha(canvas);
            this.textures.set(textureName,{
                name: textureName,
                path: imagePath,
                image: image,
                canvas: canvas,
                spineTexture: spineTexture,
                width: image.width,
                height: image.height
            });

            console.log(`✅ 紋理載入完成: ${textureName} (${image.width}x${image.height})`);
            return spineTexture;
        } catch(error) {
            console.error(`❌ 載入紋理失敗: ${imagePath}`,error);
            throw error;
        }
    }

    /**
     * 載入 Spine 骨架資料（JSON 格式）
     * @param {string} skeletonPath - 骨架 JSON 檔案路徑
     * @param {string} atlasName - 關聯的 Atlas 名稱
     * @returns {Promise<string>} 骨架名稱
     */
    async loadSkeletonJson(skeletonPath,atlasName) {
        try {
            console.log(`🦴 正在載入骨架 JSON: ${skeletonPath}`);

            const atlas=this.atlases.get(atlasName);
            if(!atlas) {
                throw new Error(`Atlas 不存在: ${atlasName}`);
            }

            const skeletonContent=await fs.readFile(skeletonPath,'utf-8');

            // 使用 Spine Runtime 的 SkeletonJson 類別
            const skeletonJson=new spine.SkeletonJson(new spine.AtlasAttachmentLoader(atlas));
            const skeletonData=skeletonJson.readSkeletonData(JSON.parse(skeletonContent));

            const skeletonName=path.basename(skeletonPath,'.json');
            this.skeletons.set(skeletonName,skeletonData);

            console.log(`✅ 骨架載入完成: ${skeletonName}`);
            console.log(`   - 骨骼數量: ${skeletonData.bones.length}`);
            console.log(`   - 插槽數量: ${skeletonData.slots.length}`);
            console.log(`   - 皮膚數量: ${skeletonData.skins.length}`);

            return skeletonName;
        } catch(error) {
            console.error(`❌ 載入骨架失敗: ${error.message}`);
            throw error;
        }
    }

    /**
     * 載入 Spine 骨架資料（二進制格式）
     * @param {string} skeletonPath - 骨架 .skel 檔案路徑
     * @param {string} atlasName - 關聯的 Atlas 名稱
     * @returns {Promise<string>} 骨架名稱
     */
    async loadSkeletonBinary(skeletonPath,atlasName) {
        try {
            console.log(`🦴 正在載入骨架二進制: ${skeletonPath}`);

            const atlas=this.atlases.get(atlasName);
            if(!atlas) {
                throw new Error(`Atlas 不存在: ${atlasName}`);
            }

            const skeletonBuffer=await fs.readFile(skeletonPath);

            // 使用 Spine Runtime 的 SkeletonBinary 類別
            const skeletonBinary=new spine.SkeletonBinary(new spine.AtlasAttachmentLoader(atlas));
            const skeletonData=skeletonBinary.readSkeletonData(new Uint8Array(skeletonBuffer));

            const skeletonName=path.basename(skeletonPath,'.skel');
            this.skeletons.set(skeletonName,skeletonData);

            console.log(`✅ 骨架載入完成: ${skeletonName}`);
            console.log(`   - 骨骼數量: ${skeletonData.bones.length}`);
            console.log(`   - 插槽數量: ${skeletonData.slots.length}`);
            console.log(`   - 皮膚數量: ${skeletonData.skins.length}`);

            return skeletonName;
        } catch(error) {
            console.error(`❌ 載入骨架失敗: ${error.message}`);
            throw error;
        }
    }

    /**
     * 提取 Atlas 區域紋理
     * @param {string} regionName - 區域名稱
     * @param {string} atlasName - Atlas 名稱
     * @returns {Promise<Canvas>} 提取的區域 Canvas
     */
    async extractRegionTexture(regionName,atlasName) {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        // 在 Spine Runtime 中查找區域
        const region=atlas.findRegion(regionName);
        if(!region) {
            throw new Error(`區域不存在: ${regionName}`);
        }

        console.log(`✂️ 提取區域紋理: ${regionName}`);
        console.log(`   位置: (${region.u}, ${region.v})`);
        console.log(`   尺寸: (${region.u2-region.u}, ${region.v2-region.v})`);

        try {
            // 獲取紋理資料
            const texture=region.texture;
            const textureName=region.page.name;
            const textureData=this.textures.get(textureName);

            if(!textureData) {
                throw new Error(`紋理資料不存在: ${textureName}`);
            }

            // 計算實際像素座標
            const x=Math.floor(region.u*textureData.width);
            const y=Math.floor(region.v*textureData.height);
            const width=Math.floor((region.u2-region.u)*textureData.width);
            const height=Math.floor((region.v2-region.v)*textureData.height);

            console.log(`   像素座標: (${x}, ${y}), 尺寸: ${width}x${height}`);

            // 創建新的 Canvas 來存儲提取的區域
            const canvas=createCanvas(width,height);
            const ctx=canvas.getContext('2d');

            // 從原始紋理中提取區域
            ctx.drawImage(
                textureData.canvas,
                x,y,width,height,
                0,0,width,height
            );

            // 快取結果
            this.regions.set(`${atlasName}:${regionName}`,{
                canvas: canvas,
                region: region,
                textureData: textureData
            });

            return canvas;
        } catch(error) {
            console.error(`❌ 提取區域紋理失敗 ${regionName}:`,error);
            throw error;
        }
    }

    /**
     * 批量提取所有區域紋理
     * @param {string} atlasName - Atlas 名稱
     * @returns {Promise<Map>} 所有提取的區域紋理
     */
    async extractAllRegionTextures(atlasName) {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        console.log(`🎯 批量提取區域紋理: ${atlasName}`);
        const regionTextures=new Map();
        let successCount=0;
        let failureCount=0;

        // 遍歷所有區域
        for(let i=0;i<atlas.regions.length;i++) {
            const region=atlas.regions[i];
            try {
                const canvas=await this.extractRegionTexture(region.name,atlasName);
                const buffer=canvas.toBuffer('image/png');

                regionTextures.set(region.name,{
                    canvas: canvas,
                    region: region,
                    buffer: buffer
                });

                successCount++;
            } catch(error) {
                console.error(`❌ 提取區域失敗 ${region.name}: ${error.message}`);
                failureCount++;
            }
        }

        console.log(`✅ 批量提取完成: 成功 ${successCount} 個，失敗 ${failureCount} 個`);
        return regionTextures;
    }

    /**
     * 保存區域紋理到檔案
     * @param {string} regionName - 區域名稱
     * @param {string} atlasName - Atlas 名稱
     * @param {string} outputPath - 輸出路徑
     */
    async saveRegionTexture(regionName,atlasName,outputPath) {
        const regionKey=`${atlasName}:${regionName}`;
        const regionData=this.regions.get(regionKey);

        if(!regionData) {
            // 如果沒有快取，嘗試提取
            const canvas=await this.extractRegionTexture(regionName,atlasName);
            const buffer=canvas.toBuffer('image/png');
            await fs.writeFile(outputPath,buffer);
        } else {
            const buffer=regionData.canvas.toBuffer('image/png');
            await fs.writeFile(outputPath,buffer);
        }

        console.log(`💾 區域紋理已保存: ${outputPath}`);
    }

    /**
     * 獲取 Atlas 資訊
     * @param {string} atlasName - Atlas 名稱
     * @returns {Object} Atlas 資訊
     */
    getAtlasInfo(atlasName) {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            return null;
        }

        return {
            name: atlasName,
            pageCount: atlas.pages.length,
            regionCount: atlas.regions.length,
            pages: atlas.pages.map(page => ({
                name: page.name,
                width: page.width,
                height: page.height
            })),
            regions: atlas.regions.map(region => ({
                name: region.name,
                u: region.u,
                v: region.v,
                u2: region.u2,
                v2: region.v2,
                width: region.width,
                height: region.height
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
            skeletons: Array.from(this.skeletons.keys()),
            textures: Array.from(this.textures.keys()),
            regions: Array.from(this.regions.keys())
        };
    }

    /**
     * 清理資源
     */
    clear() {
        this.atlases.clear();
        this.skeletons.clear();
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
    debugRegionInfo(regionName,atlasName) {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            console.log(`❌ Atlas 不存在: ${atlasName}`);
            return null;
        }

        const region=atlas.findRegion(regionName);
        if(!region) {
            console.log(`❌ 區域不存在: ${regionName}`);
            return null;
        }

        const textureName=region.page.name;
        const textureData=this.textures.get(textureName);

        return {
            region: {
                name: region.name,
                page: region.page.name,
                u: region.u,
                v: region.v,
                u2: region.u2,
                v2: region.v2,
                width: region.width,
                height: region.height,
                offsetX: region.offsetX,
                offsetY: region.offsetY,
                originalWidth: region.originalWidth,
                originalHeight: region.originalHeight,
                rotate: region.rotate
            },
            texture: textureData? {
                name: textureData.name,
                width: textureData.width,
                height: textureData.height,
                path: textureData.path
            }:null
        };
    }

    /**
     * 簡化版本：根據 Atlas 拼裝一個基本的角色圖像
     * @param {string} atlasName - Atlas 名稱
     * @param {Object} layout - 佈局配置
     * @param {number} scale - 縮放比例
     * @returns {Promise<Canvas>} 拼裝後的 Canvas
     */
    async assembleCharacter(atlasName,skeletonContent=null,scale=1.0) {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        console.log(`� 開始拼裝角色圖像: ${atlasName}`);


        // 使用 Spine Runtime 的 SkeletonJson 類別
        const skeleton=new spine.SkeletonJson(new spine.AtlasAttachmentLoader(atlas));
        const skeletonData=skeleton.readSkeletonData(skeletonContent);

        console.log(skeletonData);


        try {
            // 計算畫布大小
            let minX=0,minY=0,maxX=400,maxY=600;

            // 找出所有需要的區域
            const regionsToRender=[];
            for(const regionName of Object.keys(finalLayout)) {
                const region=atlas.findRegion(regionName);
                if(region) {
                    regionsToRender.push({
                        region: region,
                        layout: finalLayout[regionName]
                    });

                    const x=finalLayout[regionName].x;
                    const y=finalLayout[regionName].y;
                    maxX=Math.max(maxX,x+region.width);
                    maxY=Math.max(maxY,y+region.height);
                } else {
                    console.warn(`⚠️ 區域不存在: ${regionName}`);
                }
            }

            // 按 z-index 排序
            regionsToRender.sort((a,b) => a.layout.z-b.layout.z);

            // 創建畫布
            const canvasWidth=Math.ceil(maxX*scale);
            const canvasHeight=Math.ceil(maxY*scale);

            const canvas=createCanvas(canvasWidth,canvasHeight);
            const ctx=canvas.getContext('2d');

            // 設置高品質渲染
            ctx.imageSmoothingEnabled=true;
            ctx.imageSmoothingQuality='high';

            // 清除背景（透明）
            ctx.clearRect(0,0,canvasWidth,canvasHeight);

            console.log(`📐 畫布尺寸: ${canvasWidth}x${canvasHeight}`);

            // 渲染每個區域
            for(const item of regionsToRender) {
                const { region,layout }=item;

                try {
                    // 獲取紋理資料
                    const textureName=region.page.name;
                    const textureData=this.textures.get(textureName);

                    if(!textureData) {
                        console.warn(`⚠️ 紋理資料不存在: ${textureName}`);
                        continue;
                    }

                    // 計算紋理座標
                    const textureX=region.u*textureData.width;
                    const textureY=region.v*textureData.height;
                    const textureWidth=(region.u2-region.u)*textureData.width;
                    const textureHeight=(region.v2-region.v)*textureData.height;

                    // 計算目標位置
                    const destX=layout.x*scale;
                    const destY=layout.y*scale;
                    const destWidth=region.width*scale;
                    const destHeight=region.height*scale;

                    console.log(`🖼️ 繪製區域: ${region.name} at (${destX}, ${destY})`);

                    // 繪製到畫布
                    ctx.drawImage(
                        textureData.canvas,
                        textureX,textureY,textureWidth,textureHeight,
                        destX,destY,destWidth,destHeight
                    );

                } catch(error) {
                    console.warn(`⚠️ 繪製區域失敗: ${region.name}`,error.message);
                }
            }

            console.log(`✅ 角色拼裝完成: ${canvasWidth}x${canvasHeight}, ${regionsToRender.length} 個區域`);
            return canvas;

        } catch(error) {
            console.error(`❌ 拼裝角色失敗: ${error.message}`);
            throw error;
        }
    }

    /**
     * 新的拼裝角色圖像方法（支援骨架動畫渲染或自定義佈局）
     * @param {string} atlasName - Atlas 名稱
     * @param {Object|null} layoutOrSkeleton - 佈局配置或骨架內容
     * @param {number} scale - 縮放比例
     * @param {string} mode - 模式: 'layout' 或 'skeleton'
     * @param {string} animationName - 動畫名稱（骨架模式使用）
     * @param {string} skinName - 皮膚名稱（骨架模式使用）
     * @returns {Promise<Canvas>} 拼裝後的 Canvas
     */
    async assembleCharacterNew(atlasName,layoutOrSkeleton=null,scale=1.0,mode='layout',animationName=null,skinName='default') {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        console.log(`🎨 開始拼裝角色圖像: ${atlasName} (模式: ${mode})`);

        if(mode==='skeleton'&&layoutOrSkeleton) {
            // 使用骨架模式渲染動畫第一幀
            return await this.renderSkeletonFirstFrame(atlasName,layoutOrSkeleton,animationName,skinName,scale);
        }

        // 使用佈局模式（原有功能）
        const defaultLayout={
            "head": { "x": 150,"y": 100,"z": 1 },
            "body": { "x": 100,"y": 200,"z": 0 },
            "leftarm": { "x": 50,"y": 250,"z": 2 },
            "rightarm": { "x": 250,"y": 250,"z": 2 },
            "leftleg": { "x": 120,"y": 400,"z": 3 },
            "rightleg": { "x": 180,"y": 400,"z": 3 }
        };

        const finalLayout=layoutOrSkeleton||defaultLayout;

        try {
            // 計算畫布大小
            let minX=0,minY=0,maxX=400,maxY=600;

            // 找出所有需要的區域
            const regionsToRender=[];
            for(const regionName of Object.keys(finalLayout)) {
                const region=atlas.findRegion(regionName);
                if(region) {
                    regionsToRender.push({
                        region: region,
                        layout: finalLayout[regionName]
                    });

                    const x=finalLayout[regionName].x;
                    const y=finalLayout[regionName].y;
                    maxX=Math.max(maxX,x+region.width);
                    maxY=Math.max(maxY,y+region.height);
                } else {
                    console.warn(`⚠️ 區域不存在: ${regionName}`);
                }
            }

            // 按 z-index 排序
            regionsToRender.sort((a,b) => a.layout.z-b.layout.z);

            // 創建畫布
            const canvasWidth=Math.ceil(maxX*scale);
            const canvasHeight=Math.ceil(maxY*scale);

            const canvas=createCanvas(canvasWidth,canvasHeight);
            const ctx=canvas.getContext('2d');

            // 設置高品質渲染
            ctx.imageSmoothingEnabled=true;
            ctx.imageSmoothingQuality='high';

            // 清除背景（透明）
            ctx.clearRect(0,0,canvasWidth,canvasHeight);

            console.log(`📐 畫布尺寸: ${canvasWidth}x${canvasHeight}`);

            // 渲染每個區域
            for(const item of regionsToRender) {
                const { region,layout }=item;

                try {
                    // 獲取紋理資料
                    const textureName=region.page.name;
                    const textureData=this.textures.get(textureName);

                    if(!textureData) {
                        console.warn(`⚠️ 紋理資料不存在: ${textureName}`);
                        continue;
                    }

                    // 計算紋理座標
                    const textureX=region.u*textureData.width;
                    const textureY=region.v*textureData.height;
                    const textureWidth=(region.u2-region.u)*textureData.width;
                    const textureHeight=(region.v2-region.v)*textureData.height;

                    // 計算目標位置
                    const destX=layout.x*scale;
                    const destY=layout.y*scale;
                    const destWidth=region.width*scale;
                    const destHeight=region.height*scale;

                    console.log(`🖼️ 繪製區域: ${region.name} at (${destX}, ${destY})`);

                    // 繪製到畫布
                    ctx.drawImage(
                        textureData.canvas,
                        textureX,textureY,textureWidth,textureHeight,
                        destX,destY,destWidth,destHeight
                    );

                } catch(error) {
                    console.warn(`⚠️ 繪製區域失敗: ${region.name}`,error.message);
                }
            }

            console.log(`✅ 角色拼裝完成: ${canvasWidth}x${canvasHeight}, ${regionsToRender.length} 個區域`);
            return canvas;

        } catch(error) {
            console.error(`❌ 拼裝角色失敗: ${error.message}`);
            throw error;
        }
    }

    /*************  ✨ Windsurf Command ⭐  *************/
    /**
     * 繪製骨架上所有圖像
     * @param {SpineCanvasRenderer} renderer - SpineCanvasRenderer 實例
     * @param {spine.Skeleton} skeleton - 骨架實例
     */
    /*******  bfec5ed8-d8a8-4688-8334-e51ccf1b5314  *******/
    drawImages(renderer,skeleton) {
        let ctx=renderer.ctx;
        let color=renderer.tempColor;
        let skeletonColor=skeleton.color;
        let drawOrder=skeleton.drawOrder;
        if(renderer.debugRendering)
            ctx.strokeStyle="green";
        for(let i=0,n=drawOrder.length;i<n;i++) {
            let slot=drawOrder[i];
            let bone=slot.bone;
            if(!bone.active)
                continue;
            let attachment=slot.getAttachment();
            if(!(attachment instanceof spine.RegionAttachment))
                continue;
            attachment.computeWorldVertices(slot,worldVertices,0,2);
            let region=attachment.region;
            // let image=region.texture.getImage();
            let textureName=region.page.name;
            const textureData=this.textures.get(textureName);

            // 計算實際像素座標
            const x=Math.floor(region.u*textureData.width);
            const y=Math.floor(region.v*textureData.height);
            const width=Math.floor((region.u2-region.u)*textureData.width);
            const height=Math.floor((region.v2-region.v)*textureData.height);

            console.log(`   像素座標: (${x}, ${y}), 尺寸: ${width}x${height}`);
            const canvas=createCanvas(width,height);
            const ctx2=canvas.getContext('2d');
            ctx2.drawImage(
                textureData.canvas,
                x,y,width,height,
                0,0,width,height
            );


            let slotColor=slot.color;
            let regionColor=attachment.color;
            color.set(skeletonColor.r*slotColor.r*regionColor.r,skeletonColor.g*slotColor.g*regionColor.g,skeletonColor.b*slotColor.b*regionColor.b,skeletonColor.a*slotColor.a*regionColor.a);
            ctx.save();
            ctx.transform(bone.a,bone.c,bone.b,bone.d,bone.worldX,bone.worldY);
            ctx.translate(attachment.offset[0],attachment.offset[1]);
            ctx.rotate(attachment.rotation*Math.PI/180);
            let atlasScale=attachment.width/region.originalWidth;
            ctx.scale(atlasScale*attachment.scaleX,atlasScale*attachment.scaleY);
            let w=region.width,h=region.height;
            ctx.translate(w/2,h/2);
            if(attachment.region.degrees==90) {
                let t=w;
                w=h;
                h=t;
                ctx.rotate(-Math.PI/2);
            }
            ctx.scale(1,-1);
            ctx.translate(-w/2,-h/2);
            ctx.globalAlpha=color.a;
            ctx.drawImage(canvas,x,y,width,height,
                0,0,width,height);
            if(renderer.debugRendering)
                ctx.strokeRect(0,0,w,h);
            ctx.restore();
        }
    }

    /**
     * 使用官方 Spine Runtime 渲染器渲染動畫第一幀
     * @param {string} atlasName - Atlas 名稱
     * @param {Object} skeletonContent - 骨架 JSON 內容
     * @param {string} animationName - 動畫名稱（可選）
     * @param {string} skinName - 皮膚名稱（預設為 default）
     * @param {number} scale - 縮放比例
     * @returns {Promise<Canvas, Array>} 拼裝後的 Canvas
     */
    async renderWithSpineRuntime(atlasName,skeletonContent,animationName=null,skinName='default',scale=1.0) {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        console.log(`🎬 使用官方 Spine Runtime 渲染: ${atlasName}`);

        if(!skeletonContent) {
            throw new Error('需要提供骨架資料 (skeletonContent)');
        }

        try {
            // 使用 Spine Runtime 的 SkeletonJson 類別
            let atlasLoader=new spine.AtlasAttachmentLoader(atlas);
            const skeletonJson=new spine.SkeletonJson(atlasLoader);
            skeletonJson.scale=scale;
            const skeletonData=skeletonJson.readSkeletonData(skeletonContent);

            console.log(`📊 骨架資料載入完成:`);
            console.log(`   - 骨骼數量: ${skeletonData.bones.length}`);
            console.log(`   - 插槽數量: ${skeletonData.slots.length}`);
            console.log(`   - 皮膚數量: ${skeletonData.skins.length}`);
            console.log(`   - 動畫數量: ${skeletonData.animations.length}`);

            // 創建骨架實例
            const skeleton=new spine.Skeleton(skeletonData);;
            const animationState=new spine.AnimationState(new spine.AnimationStateData(skeleton.data));

            // 設置皮膚
            if(skinName&&skinName!=='default') {
                const skin=skeletonData.findSkin(skinName);
                if(skin) {
                    skeleton.setSkin(skin);
                    console.log(`👔 使用皮膚: ${skinName}`);
                } else {
                    console.log(`⚠️ 皮膚不存在: ${skinName}，使用預設設置`);
                }
            }
            //skeleton.setSlotsToSetupPose();
            //skeleton.setToSetupPose();
            skeleton.setSkinByName('default');
            const canvasSize=512
            const padding=64;
            //skeleton.setToSetupPose();

            // 如果指定了動畫，應用動畫的第一幀
            if(animationName) {
                const animation=skeletonData.findAnimation(animationName);
                if(animation) {
                    animation.apply(skeleton,0,0,false,[],1,spine.MixBlend.setup,spine.MixDirection.mixIn);
                    console.log(`🎭 應用動畫: ${animationName} (第一幀)`);
                } else {
                    console.warn(`⚠️ 動畫不存在: ${animationName}，使用初始姿勢`);
                    console.log(`📋 可用動畫: ${skeletonData.animations.map(a => a.name).join(', ')}`);
                }
            } else {
                let canvasList={};
                skeletonData.animations.map(a => {
                    let image;
                    animationState.setAnimation(0,a.name,true);
                    animationState.update(3);
                    animationState.apply(skeleton);
                    for(let i=0,n=skeleton.drawOrder.length;i<n;i++) {
                        let slot=skeleton.drawOrder[i];
                        let attachment=slot.getAttachment();
                        if(!(attachment instanceof spine.RegionAttachment||attachment instanceof spine.MeshAttachment))
                            continue;
                        let region=attachment.region;
                        const textureName=region.page.name;
                        const textureData=this.textures.get(textureName);
                        image=textureData.image;
                        region.texture=textureData.spineTexture;
                    }
                    skeleton.updateWorldTransform("update");
                    const padding=64;
                    const canvas=createCanvas(canvasSize+padding,canvasSize+padding);
                    const ctx=canvas.getContext('2d');
                    //ctx.save();
                    ctx.translate((canvasSize+padding)/2,canvasSize+(canvasSize)/4-padding); // 移到畫布中心
                    ctx.scale(scale,-scale); // Y軸翻轉是因為 Spine 坐標系與 Canvas 不同
                    ctx.save();
                    const renderer=new spineCanvas.SkeletonRenderer(ctx);
                    renderer.triangleRendering=true;
                    renderer.draw(skeleton);
                    canvasList[a.name]=canvas;
                })
                return canvasList;
            }
            animationState.setAnimation(0,"v2_w_staff_idle01_f",false);

            animationState.update(60);
            animationState.apply(skeleton);

            //console.log(skeleton);
            console.log(spine.Physics);

            // skeleton.updateWorldTransform(0);
            skeleton.update(1);
            skeleton.updateWorldTransform(0);
            let image;
            for(let i=0,n=skeleton.drawOrder.length;i<n;i++) {
                let slot=skeleton.drawOrder[i];
                let attachment=slot.getAttachment();
                if(!(attachment instanceof spine.RegionAttachment||attachment instanceof spine.MeshAttachment))
                    continue;
                let region=attachment.region;
                const textureName=region.page.name;
                const textureData=this.textures.get(textureName);
                image=textureData.image;
                region.texture=textureData.spineTexture;
            }


            // 創建畫布
            const canvas=createCanvas(canvasSize+padding,canvasSize+padding);
            const ctx=canvas.getContext('2d');


            // 清除背景
            ctx.clearRect(0,0,image.width+padding,image.height+padding);
            const renderer=new spineCanvas.SkeletonRenderer(ctx);
            //renderer.debugRendering=true;

            // 設置變換矩陣（居中並縮放）
            ctx.save();
            ctx.translate((image.width+padding)/2,image.height+(image.height)/4-padding); // 移到畫布中心
            ctx.scale(scale,-scale); // Y軸翻轉是因為 Spine 坐標系與 Canvas 不同

            //this.drawImages(renderer,skeleton);
            //return canvas;

            renderer.triangleRendering=true;
            renderer.draw(skeleton);
            console.log(`✅ 使用官方 SkeletonRenderer 渲染完成: ${canvasSize}x${canvasSize}`);

            //ctx.restore();
            return canvas;
            // 嘗試使用官方渲染器
            try {
                // 創建 Spine Canvas 渲染器
                const renderer=new spineCanvas.SkeletonRenderer(ctx);
                renderer.debugRendering=true;

                // 設置變換矩陣（居中並縮放）
                ctx.save();
                ctx.translate(canvasSize/2,canvasSize/2); // 移到畫布中心
                ctx.scale(scale,-scale); // Y軸翻轉是因為 Spine 坐標系與 Canvas 不同

                // 使用官方渲染器渲染骨架
                renderer.draw(skeleton);
                console.log(`✅ 使用官方 SkeletonRenderer 渲染完成: ${canvasSize}x${canvasSize}`);

                ctx.restore();
                return canvas;

            } catch(rendererError) {
                console.warn(`⚠️ 官方 SkeletonRenderer 失敗: ${rendererError.message}`);
                ctx.restore();

                // 回退到簡單的區域渲染
                console.log(`🔄 使用簡化區域渲染...`);

                // 清除畫布
                ctx.clearRect(0,0,canvasSize,canvasSize);

                // 設置變換
                ctx.save();
                ctx.translate(canvasSize/2,canvasSize/2); // 移到畫布中心
                ctx.scale(scale,-scale); // Y軸翻轉是因為 Spine 坐標系與 Canvas 不同

                const canvas2=createCanvas(canvasSize,canvasSize);
                const ctx2=canvas2.getContext('2d');
                //ctx2.translate(canvasSize/2,canvasSize/2); // 移到畫布中心
                ctx2.scale(scale,-scale); // Y軸翻轉是因為 Spine 坐標系與 Canvas 不同

                const color=new spine.Color();
                let skeletonColor=skeleton.color;
                let drawOrder=skeleton.drawOrder;
                const isDebug=true;
                if(isDebug) {
                    ctx2.strokeStyle="green";
                }
                for(let i=0,n=drawOrder.length;i<n;i++) {
                    let slot=drawOrder[i];
                    let bone=slot.bone;
                    if(!bone.active)
                        continue;
                    let attachment=slot.getAttachment();
                    if(!(attachment instanceof spine.RegionAttachment))
                        continue;
                    attachment.computeWorldVertices(slot,worldVertices,0,2);
                    let region=attachment.region;
                    const textureName=region.page.name;
                    const textureData=this.textures.get(textureName);
                    let image=textureData.image;
                    let slotColor=slot.color;
                    let regionColor=attachment.color;
                    color.set(skeletonColor.r*slotColor.r*regionColor.r,skeletonColor.g*slotColor.g*regionColor.g,skeletonColor.b*slotColor.b*regionColor.b,skeletonColor.a*slotColor.a*regionColor.a);
                    ctx2.save();
                    //console.log(bone);

                    console.log(bone.a,bone.c,bone.b,bone.d,bone.worldX,bone.worldY);

                    ctx2.transform(bone.a,bone.c,bone.b,bone.d,bone.worldX,bone.worldY);
                    ctx2.translate(attachment.offset[0],attachment.offset[1]);
                    //ctx2.rotate(attachment.rotation*Math.PI/180);
                    let atlasScale=attachment.width/region.originalWidth;
                    ctx2.scale(atlasScale*attachment.scaleX,atlasScale*attachment.scaleY);
                    let w=region.width,h=region.height;
                    ctx2.translate(w/2,h/2);
                    if(attachment.region.degrees==90) {
                        let t=w;
                        w=h;
                        h=t;
                        ctx2.rotate(-Math.PI/2);
                    }
                    ctx2.scale(1,-1);
                    ctx2.translate(-w/2,-h/2);
                    ctx2.globalAlpha=color.a;
                    ctx2.drawImage(image,image.width*region.u,image.height*region.v,w,h,0,0,w,h);
                    if(isDebug) {
                        //ctx2.strokeRect(0,0,w,h);
                    }
                    ctx2.restore();
                }
                return canvas2;

                // 簡單地渲染所有可見的附件
                for(let i=0;i<skeleton.slots.length;i++) {
                    continue;
                    const slot=skeleton.slots[i];
                    if(!slot.attachment) continue;

                    if(slot.attachment instanceof spine.RegionAttachment) {
                        const attachment=slot.getAttachment();
                        let bone=slot.bone;
                        attachment.computeWorldVertices(slot,worldVertices,0,2);
                        const region=attachment.region;

                        if(region) {
                            // 獲取紋理
                            const textureName=region.page.name;
                            const textureData=this.textures.get(textureName);

                            if(textureData) {
                                // 計算紋理座標
                                const textureX=region.u*textureData.width;
                                const textureY=region.v*textureData.height;
                                const textureWidth=(region.u2-region.u)*textureData.width;
                                const textureHeight=(region.v2-region.v)*textureData.height;

                                // 簡單地將附件放在中心附近
                                const offsetX=(attachment.x||0);
                                const offsetY=(attachment.y||0);

                                ctx.save();
                                // ctx.transform(bone.a, bone.c, bone.b, bone.d, bone.worldX, bone.worldY);
                                ctx.translate(attachment.offset[0],attachment.offset[1]);
                                ctx.rotate(attachment.rotation*Math.PI/180);
                                let atlasScale=attachment.width/region.originalWidth;
                                ctx.scale(atlasScale*attachment.scaleX,atlasScale*attachment.scaleY);
                                let w=region.width,h=region.height;
                                ctx.translate(w/2,h/2);
                                if(attachment.region.degrees==90) {
                                    let t=w;
                                    w=h;
                                    h=t;
                                    ctx.rotate(-Math.PI/2);
                                }
                                ctx.scale(1,-1);
                                ctx.translate(-w/2,-h/2);

                                /*ctx.drawImage(
                                    textureData.canvas,
                                    textureX,textureY,textureWidth,textureHeight,
                                    offsetX-(attachment.width||region.width)/2,
                                    offsetY-(attachment.height||region.height)/2,
                                    attachment.width||region.width,
                                    attachment.height||region.height
                                );*/
                                ctx.drawImage(textureData.canvas,textureData.width*region.u,textureData.height*region.v,w,h,0,0,w,h);
                                ctx.restore();
                            }
                        }
                    }
                }

                ctx.restore();
                console.log(`✅ 簡化渲染完成: ${canvasSize}x${canvasSize}`);
                return canvas;
            }

        } catch(error) {
            console.error(`❌ 官方 Runtime 渲染失敗: ${error.message}`);
            console.error(error.stack);
            throw error;
        }
    }

    /**
     * 渲染骨架到 Canvas 上下文
     * @param {CanvasRenderingContext2D} ctx - Canvas 上下文
     * @param {spine.Skeleton} skeleton - 骨架實例
     */
    async renderSkeleton(ctx,skeleton) {
        // 按照深度順序渲染插槽
        for(let i=0;i<skeleton.drawOrder.length;i++) {
            const slot=skeleton.drawOrder[i];
            if(!slot.attachment) continue;

            const attachment=slot.attachment;

            if(attachment instanceof spine.RegionAttachment) {
                await this.renderRegionAttachment(ctx,slot,attachment);
            } else if(attachment instanceof spine.MeshAttachment) {
                await this.renderMeshAttachment(ctx,slot,attachment);
            }
        }
    }

    /**
     * 渲染區域附件
     * @param {CanvasRenderingContext2D} ctx - Canvas 上下文
     * @param {spine.Slot} slot - 插槽
     * @param {spine.RegionAttachment} attachment - 區域附件
     */
    async renderRegionAttachment(ctx,slot,attachment) {
        const region=attachment.region;
        if(!region) return;

        // 獲取紋理
        const textureName=region.page.name;
        const textureData=this.textures.get(textureName);
        if(!textureData) {
            console.warn(`⚠️ 紋理不存在: ${textureName}`);
            return;
        }

        // 計算世界座標
        const vertices=new Array(8);
        attachment.computeWorldVertices(slot.bone,vertices,0,2);

        // 設置混合模式和透明度
        ctx.save();
        ctx.globalAlpha=slot.color.a*attachment.color.a;

        // 應用顏色混合（簡化版本）
        if(slot.color.r!==1||slot.color.g!==1||slot.color.b!==1||
            attachment.color.r!==1||attachment.color.g!==1||attachment.color.b!==1) {
            // 這裡可以實作更複雜的顏色混合，現在先簡化處理
        }

        // 計算紋理座標
        const u=region.u;
        const v=region.v;
        const u2=region.u2;
        const v2=region.v2;

        const textureX=u*textureData.width;
        const textureY=v*textureData.height;
        const textureWidth=(u2-u)*textureData.width;
        const textureHeight=(v2-v)*textureData.height;

        // 繪製變換後的區域
        ctx.setTransform(
            (vertices[2]-vertices[0])/attachment.width,
            (vertices[3]-vertices[1])/attachment.width,
            (vertices[6]-vertices[0])/attachment.height,
            (vertices[7]-vertices[1])/attachment.height,
            vertices[0],
            vertices[1]
        );

        try {
            ctx.drawImage(
                textureData.canvas,
                textureX,textureY,textureWidth,textureHeight,
                0,0,attachment.width,attachment.height
            );
        } catch(error) {
            console.warn(`⚠️ 繪製區域失敗: ${attachment.name}`,error.message);
        }

        ctx.restore();
    }

    /**
     * 渲染網格附件
     * @param {CanvasRenderingContext2D} ctx - Canvas 上下文  
     * @param {spine.Slot} slot - 插槽
     * @param {spine.MeshAttachment} attachment - 網格附件
     */
    async renderMeshAttachment(ctx,slot,attachment) {
        const region=attachment.region;
        if(!region) return;

        // 獲取紋理
        const textureName=region.page.name;
        const textureData=this.textures.get(textureName);
        if(!textureData) {
            console.warn(`⚠️ 紋理不存在: ${textureName}`);
            return;
        }

        // 計算世界頂點
        const vertices=new Array(attachment.worldVerticesLength);
        attachment.computeWorldVertices(slot,0,attachment.worldVerticesLength,vertices,0,2);

        // 設置混合模式和透明度
        ctx.save();
        ctx.globalAlpha=slot.color.a*attachment.color.a;

        // 對於網格，我們簡化為渲染三角形
        const triangles=attachment.triangles;
        const uvs=attachment.uvs;

        for(let i=0;i<triangles.length;i+=3) {
            const i1=triangles[i]*2;
            const i2=triangles[i+1]*2;
            const i3=triangles[i+2]*2;

            // 三角形的世界座標
            const x1=vertices[i1],y1=vertices[i1+1];
            const x2=vertices[i2],y2=vertices[i2+1];
            const x3=vertices[i3],y3=vertices[i3+1];

            // UV 座標
            const u1=uvs[i1],v1=uvs[i1+1];
            const u2=uvs[i2],v2=uvs[i2+1];
            const u3=uvs[i3],v3=uvs[i3+1];

            // 繪製紋理三角形（簡化實作）
            try {
                this.drawTexturedTriangle(ctx,textureData.canvas,
                    x1,y1,u1,v1,
                    x2,y2,u2,v2,
                    x3,y3,u3,v3);
            } catch(error) {
                console.warn(`⚠️ 繪製網格三角形失敗: ${attachment.name}`);
            }
        }

        ctx.restore();
    }

    /**
     * 繪製紋理三角形（簡化版本）
     */
    drawTexturedTriangle(ctx,texture,x1,y1,u1,v1,x2,y2,u2,v2,x3,y3,u3,v3) {
        // 簡化實作：繪製填充三角形
        ctx.fillStyle='#888888'; // 灰色佔位符
        ctx.beginPath();
        ctx.moveTo(x1,y1);
        ctx.lineTo(x2,y2);
        ctx.lineTo(x3,y3);
        ctx.closePath();
        ctx.fill();
    }

    /**
     * 使用 Spine Runtime 官方功能渲染動畫第一幀
     * @param {string} atlasName - Atlas 名稱
     * @param {Object} skeletonContent - 骨架 JSON 內容
     * @param {string} animationName - 動畫名稱（可選）
     * @param {string} skinName - 皮膚名稱（預設為 default）
     * @param {number} scale - 縮放比例
     * @returns {Promise<Canvas>} 拼裝後的 Canvas
     */
    async renderSkeletonFirstFrame(atlasName,skeletonContent,animationName=null,skinName='default',scale=1.0) {
        const atlas=this.atlases.get(atlasName);
        if(!atlas) {
            throw new Error(`Atlas 不存在: ${atlasName}`);
        }

        console.log(`🎬 開始渲染骨架動畫第一幀: ${atlasName}`);

        if(!skeletonContent) {
            throw new Error('需要提供骨架資料 (skeletonContent)');
        }

        try {
            // 使用 Spine Runtime 的 SkeletonJson 類別
            const skeletonJson=new spine.SkeletonJson(new spine.AtlasAttachmentLoader(atlas));
            const skeletonData=skeletonJson.readSkeletonData(skeletonContent);

            console.log(`📊 骨架資料載入完成:`);
            console.log(`   - 骨骼數量: ${skeletonData.bones.length}`);
            console.log(`   - 插槽數量: ${skeletonData.slots.length}`);
            console.log(`   - 皮膚數量: ${skeletonData.skins.length}`);
            console.log(`   - 動畫數量: ${skeletonData.animations.length}`);

            // 創建骨架實例
            const skeleton=new spine.Skeleton(skeletonData);

            // 初始化必要的屬性
            if(!skeleton.physics) {
                skeleton.physics=null;
            }

            // 設置皮膚
            const skin=skeletonData.findSkin(skinName);
            if(skin) {
                skeleton.setSkin(skin);
                skeleton.setSlotsToSetupPose();
                console.log(`👔 使用皮膚: ${skinName}`);
            } else {
                console.log(`⚠️ 皮膚不存在: ${skinName}，使用預設設置`);
                // 嘗試使用第一個可用的皮膚
                if(skeletonData.skins.length>0) {
                    skeleton.setSkin(skeletonData.skins[0]);
                    skeleton.setSlotsToSetupPose();
                    console.log(`👔 使用第一個可用皮膚: ${skeletonData.skins[0].name}`);
                }
            }

            // 設置到初始姿勢
            skeleton.setToSetupPose();

            // 如果指定了動畫，應用動畫的第一幀
            if(animationName) {
                const animation=skeletonData.findAnimation(animationName);
                if(animation) {
                    animation.apply(skeleton,0,0,false,[],1,spine.MixBlend.setup,spine.MixDirection.mixIn);
                    console.log(`🎭 應用動畫: ${animationName} (第一幀)`);
                } else {
                    console.warn(`⚠️ 動畫不存在: ${animationName}，使用初始姿勢`);
                    // 列出可用的動畫
                    if(skeletonData.animations.length>0) {
                        console.log(`📋 可用動畫: ${skeletonData.animations.map(a => a.name).join(', ')}`);
                    }
                }
            } else {
                console.log(`🎭 使用初始姿勢（未指定動畫）`);
                if(skeletonData.animations.length>0) {
                    console.log(`📋 可用動畫: ${skeletonData.animations.map(a => a.name).join(', ')}`);
                }
            }

            // 更新世界變換（使用安全的方法）
            try {
                // 首先初始化所有骨骼的世界座標
                for(let i=0;i<skeleton.bones.length;i++) {
                    const bone=skeleton.bones[i];
                    if(bone.worldX===undefined) bone.worldX=bone.x||0;
                    if(bone.worldY===undefined) bone.worldY=bone.y||0;
                    if(bone.worldRotation===undefined) bone.worldRotation=bone.rotation||0;
                    if(bone.worldScaleX===undefined) bone.worldScaleX=bone.scaleX||1;
                    if(bone.worldScaleY===undefined) bone.worldScaleY=bone.scaleY||1;
                }

                skeleton.updateWorldTransform();
            } catch(error) {
                console.warn(`⚠️ updateWorldTransform 失敗，嘗試替代方法: ${error.message}`);
                // 手動更新骨骼世界變換
                for(let i=0;i<skeleton.bones.length;i++) {
                    const bone=skeleton.bones[i];
                    // 確保世界座標屬性存在
                    bone.worldX=bone.x||0;
                    bone.worldY=bone.y||0;
                    bone.worldRotation=bone.rotation||0;
                    bone.worldScaleX=bone.scaleX||1;
                    bone.worldScaleY=bone.scaleY||1;

                    if(bone.parent) {
                        try {
                            bone.updateWorldTransform();
                        } catch(e) {
                            // 忽略單個骨骼更新錯誤
                        }
                    }
                }
            }

            // 計算骨架邊界框（安全方法）
            let bounds={ x: 0,y: 0,width: 512,height: 512 };
            try {
                bounds=this.calculateSkeletonBounds(skeleton);
            } catch(error) {
                console.warn(`⚠️ 計算邊界失敗，使用預設邊界: ${error.message}`);
                bounds={ x: 0,y: 0,width: 512,height: 512 };
            }
            console.log(`📐 骨架邊界: ${bounds.width.toFixed(1)}x${bounds.height.toFixed(1)} at (${bounds.x.toFixed(1)}, ${bounds.y.toFixed(1)})`);

            // 創建畫布（添加一些邊距）
            const padding=100;
            const canvasWidth=Math.ceil((bounds.width*scale)+(padding*2));
            const canvasHeight=Math.ceil((bounds.height*scale)+(padding*2));

            const canvas=createCanvas(canvasWidth,canvasHeight);
            const ctx=canvas.getContext('2d');

            // 設置高品質渲染
            ctx.imageSmoothingEnabled=true;
            ctx.imageSmoothingQuality='high';

            // 清除背景（透明）
            ctx.clearRect(0,0,canvasWidth,canvasHeight);

            console.log(`📐 畫布尺寸: ${canvasWidth}x${canvasHeight}`);

            // 設置變換矩陣（平移到畫布中央，考慮邊界）
            ctx.save();
            ctx.translate(padding-(bounds.x*scale),padding-(bounds.y*scale));
            ctx.scale(scale,scale);

            // 渲染骨架
            await this.renderSkeleton(ctx,skeleton);

            ctx.restore();

            console.log(`✅ 骨架動畫第一幀渲染完成: ${canvasWidth}x${canvasHeight}`);
            return canvas;

        } catch(error) {
            console.error(`❌ 渲染骨架失敗: ${error.message}`);
            console.error(error.stack);
            throw error;
        }
    }

    /**
     * 計算骨架邊界框
     * @param {spine.Skeleton} skeleton - 骨架實例
     * @returns {Object} 邊界框 {x, y, width, height}
     */
    calculateSkeletonBounds(skeleton) {
        let minX=Number.MAX_VALUE;
        let minY=Number.MAX_VALUE;
        let maxX=Number.MIN_VALUE;
        let maxY=Number.MIN_VALUE;

        for(let i=0;i<skeleton.slots.length;i++) {
            const slot=skeleton.slots[i];
            if(!slot.attachment) continue;

            if(slot.attachment instanceof spine.RegionAttachment) {
                const attachment=slot.attachment;
                const vertices=new Array(8);
                attachment.computeWorldVertices(slot.bone,vertices,0,2);

                for(let j=0;j<8;j+=2) {
                    const x=vertices[j];
                    const y=vertices[j+1];
                    minX=Math.min(minX,x);
                    minY=Math.min(minY,y);
                    maxX=Math.max(maxX,x);
                    maxY=Math.max(maxY,y);
                }
            } else if(slot.attachment instanceof spine.MeshAttachment) {
                const attachment=slot.attachment;
                const vertices=new Array(attachment.worldVerticesLength);
                attachment.computeWorldVertices(slot,0,attachment.worldVerticesLength,vertices,0,2);

                for(let j=0;j<vertices.length;j+=2) {
                    const x=vertices[j];
                    const y=vertices[j+1];
                    minX=Math.min(minX,x);
                    minY=Math.min(minY,y);
                    maxX=Math.max(maxX,x);
                    maxY=Math.max(maxY,y);
                }
            }
        }

        // 如果沒有找到有效邊界，返回預設值
        if(minX===Number.MAX_VALUE) {
            return { x: 0,y: 0,width: 512,height: 512 };
        }

        return {
            x: minX,
            y: minY,
            width: maxX-minX,
            height: maxY-minY
        };
    }
}

export default SpineResourceManager;
