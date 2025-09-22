import { observer } from "mobx-react";
import React from "react";
import { Blending, BlendingDstFactor, BlendingEquation, WebGLRenderer } from "three";
import { getConfigurations } from "utils/common";
import Controller from "./controller";
import { Text } from 'troika-three-text';
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';
import { EffectComposer } from 'three/examples/jsm/postprocessing/EffectComposer';
import { SSAARenderPass } from 'three/examples/jsm/postprocessing/SSAARenderPass';
import Stats from 'three/examples/jsm/libs/stats.module.js';

interface Props {
    controller: Controller
}

THREE.ColorManagement.enabled = true;

@observer
export default class CustomProfileCard extends React.Component<Props> {
    private renderer: WebGLRenderer | undefined;
    private composer: EffectComposer | undefined;
    private controls: OrbitControls | undefined;
    private scene = new THREE.Scene();
    private camera: any;
    private loader = new THREE.TextureLoader();
    private stats=new Stats();
    private timeoutId: ReturnType<typeof setTimeout> | null = null;
    private FPS = 24;

    render() {
        const controller = this.props.controller;
        if (controller.settings.userCustomProfileCards && controller.UserCustomProfileSeq != -1) {
            console.log('render');
            const _width = getConfigurations('prsk.custom_profile.width', `${window.innerWidth}`);
            const _height = getConfigurations('prsk.custom_profile.height', `${window.innerHeight}`);
            const camera_type = getConfigurations('prsk.custom_profile.camera.type', `PerspectiveCamera`);
            const width: number = +_width!;
            const height: number = +_height!;
            const custom_profile = document.getElementById('custom_profile') ?? undefined;
            const _camera_left = getConfigurations('prsk.custom_profile.camera.left', `${width / - 2}`);
            const _camera_right = getConfigurations('prsk.custom_profile.camera.right', `${width / 2}`);
            const _camera_top = getConfigurations('prsk.custom_profile.camera.top', `${height / 2}`);
            const _camera_bottom = getConfigurations('prsk.custom_profile.camera.bottom', `${height / - 2}`);
            const camera_left: number = +_camera_left!;
            const camera_right: number = +_camera_right!;
            const camera_top: number = +_camera_top!;
            const camera_bottom: number = +_camera_bottom!;
            const _camera_near = getConfigurations('prsk.custom_profile.camera.near', `0.1`);
            const _camera_far = getConfigurations('prsk.custom_profile.camera.far', `1000`);
            const _camera_pos_z = getConfigurations('prsk.custom_profile.camera.pos.z', `5`);
            const camera_near: number = +_camera_near!;
            const camera_far: number = +_camera_far!;
            const camera_pos_z: number = +_camera_pos_z!;
            const _camera_fov = getConfigurations('prsk.custom_profile.camera.fov', `75`);
            const camera_fov: number = +_camera_fov!;
            const _shape_alphaTest = getConfigurations('prsk.custom_profile.shape.alphaTest', `0`);
            const shape_alphaTest: number = +_shape_alphaTest!;
            const shape_premultipliedAlpha = getConfigurations('prsk.custom_profile.shape.premultipliedAlpha', `false`) == 'true';
            const shape_needsUpdate = getConfigurations('prsk.custom_profile.shape.needsUpdate', `false`) == 'true';
            const shape_transparent = getConfigurations('prsk.custom_profile.shape.transparent', `false`) == 'true';
            const shape_alphaMap = getConfigurations('prsk.custom_profile.shape.alphaMap', `false`) == 'true';
            const shape_alphaToCoverage = getConfigurations('prsk.custom_profile.shape.alphaToCoverage', `false`) == 'true';
            const shape_clipShadows = getConfigurations('prsk.custom_profile.shape.clipShadows', `false`) == 'true';
            const shape_forceSinglePass = getConfigurations('prsk.custom_profile.shape.forceSinglePass', `false`) == 'true';
            const shape_vertexColors = getConfigurations('prsk.custom_profile.shape.vertexColors', `false`) == 'true';
            const renderer_premultipliedAlpha = getConfigurations('prsk.custom_profile.renderer.premultipliedAlpha', `false`) == 'true';
            const renderer_alpha = getConfigurations('prsk.custom_profile.renderer.alpha', `false`) == 'true';
            const renderer_alpha_only = getConfigurations('prsk.custom_profile.renderer.alphaMap_only', `false`) == 'true';
            const renderer_antialias = getConfigurations('prsk.custom_profile.renderer.antialias', `false`) == 'true';

            const _blending_mode = getConfigurations('prsk.custom_profile.blending.mode', `5`);
            const _blending_equation = getConfigurations('prsk.custom_profile.blending.equation', `100`);
            const _blending_src = getConfigurations('prsk.custom_profile.blending.src', `204`);
            const _blending_dst = getConfigurations('prsk.custom_profile.blending.dst', `205`);
            const _blending_src_alpha = getConfigurations('prsk.custom_profile.blending.src_alpha', `null`);
            const _blending_dst_alpha = getConfigurations('prsk.custom_profile.blending.dst_alpha', `null`);
            const blending_mode: number = +_blending_mode!;
            const blending_equation: number = +_blending_equation!;
            const blending_src: number = +_blending_src!;
            const blending_dst: number = +_blending_dst!;
            const blending_src_alpha: null | number = _blending_src_alpha == 'null' ? null : +_blending_dst!;
            const blending_dst_alpha: null | number = _blending_dst_alpha == 'null' ? null : +_blending_dst!;

            const enableRotate = getConfigurations('prsk.custom_profile.controls.rotate', `false`) == 'true';
            const enableZoom = getConfigurations('prsk.custom_profile.controls.zoom', `false`) == 'true';
            const enablePan = getConfigurations('prsk.custom_profile.controls.pan', `false`) == 'true';
            const outputColorSpace = getConfigurations('prsk.custom_profile.output.color_space', `srgb-linear`);

            if (camera_type == "OrthographicCamera") {
                this.camera = new THREE.OrthographicCamera(camera_left, camera_right, camera_top, camera_bottom, camera_near, camera_far);
            } else {
                var fieldOfView = camera_fov;
                var aspectRatio = width / height;
                var nearPlane = camera_near;
                var farPlane = camera_far;
                this.camera = new THREE.PerspectiveCamera(
                    fieldOfView, aspectRatio, nearPlane, farPlane
                );
            }
            this.camera.position.z = camera_pos_z;
            this.renderer = new THREE.WebGLRenderer({ alpha: renderer_alpha, antialias: renderer_antialias, premultipliedAlpha: renderer_premultipliedAlpha, canvas: document.getElementById('custom_profile') ?? undefined });
            this.renderer.autoClear = false; // 減少畫布重繪
            this.renderer.outputColorSpace = outputColorSpace as THREE.ColorSpace;
            var devicePixelRatio = window.devicePixelRatio || 1; // To handle high pixel density displays
            this.renderer.setSize(custom_profile ? custom_profile.offsetWidth : window.innerWidth, (custom_profile ? custom_profile.offsetWidth : window.innerWidth) * (370 / 840));
            this.renderer.setPixelRatio(devicePixelRatio);
            // document.body.appendChild(this.renderer.domElement);

            this.scene.clear();
            if (this.composer != undefined) {
                this.composer.dispose();
            }
            if (this.timeoutId !== null) {
                clearTimeout(this.timeoutId);
            }
            this.composer = new EffectComposer(this.renderer);
            const renderPass = new SSAARenderPass(this.scene, this.camera);
            this.controls = new OrbitControls(this.camera, this.renderer.domElement);
            this.controls.enableRotate = enableRotate;
            this.controls.enableZoom = enableZoom;
            this.controls.enablePan = enablePan;
            this.composer.addPass(renderPass);
            controller.UserCustomProfileCards.forEach((d) => {
                if (d.seq != controller.UserCustomProfileSeq) return;
                d.branchs.forEach((dd) => {
                    var group = new THREE.Group();
                    var geometry = new THREE.PlaneGeometry(dd.g[0], dd.g[1]);
                    if (dd.i != null) {
                        var material = new THREE.MeshBasicMaterial({
                            map: this.loader.load(dd.i),
                            transparent: true, premultipliedAlpha: true
                        });
                        if (dd.sh !== undefined) {
                            var material2 = new THREE.SpriteMaterial({
                                map: this.loader.load(dd.i),
                                transparent: true, premultipliedAlpha: true
                            });
                            if (shape_alphaMap) {
                                material2.alphaMap = this.loader.load(dd.i);
                                if (renderer_alpha_only) {
                                    material2.map = null;
                                }
                            }
                            material2.transparent = shape_transparent;
                            material2.opacity = dd.sh.a;
                            // material.alphaTest = shape_alphaTest;
                            material2.alphaTest = material2.opacity - shape_alphaTest;
                            material2.clipShadows = shape_clipShadows;
                            material2.alphaToCoverage = shape_alphaToCoverage;
                            material2.forceSinglePass = shape_forceSinglePass;
                            material2.color.set(new THREE.Color(dd.sh.c));
                            material2.premultipliedAlpha = shape_premultipliedAlpha;
                            material2.needsUpdate = shape_needsUpdate;
                            material2.vertexColors = shape_vertexColors;
                            material2.blending = blending_mode as Blending;
                            material2.blendEquation = blending_equation as BlendingEquation;
                            material2.blendSrc = blending_src as BlendingDstFactor;
                            material2.blendDst = blending_dst as BlendingDstFactor;
                            material2.blendDstAlpha = blending_src_alpha;
                            material2.blendSrcAlpha = blending_dst_alpha;
                            var m = material2.clone();
                            var sprite = new THREE.Sprite(m);
                            sprite.scale.set(dd.g[0], dd.g[1], 1);
                            group.add(sprite);
                        } else {
                            var mesh = new THREE.Mesh(geometry, material);
                            group.add(mesh);
                        }
                    } else {
                        if (dd.tt !== undefined) {
                            //let sprite = addText(dd.tt.t, dd.tt.s);
                            //group.add(sprite);

                            // Create:
                            const myText = new Text();
                            group.add(myText);

                            // Set properties to configure:
                            myText.text = dd.tt.t;
                            myText.font = dd.tt.f;
                            myText.fontSize = dd.tt.s;
                            // myText.position.z = -2
                            myText.color = dd.tt.c;
                            myText.outlineColor = dd.tt.oc;
                            myText.outlineWidth = dd.tt.os;
                            myText.lineHeight = dd.tt.ls;
                            myText.textAlign = dd.tt.ta;
                            myText.anchorX = dd.tt.tax;
                            myText.anchorY = dd.tt.tay;

                            // Update the rendering:
                            myText.sync()
                            /*
                            sprite.fontSize = dd.tt.s;
                            sprite.color = dd.tt.c;
                            sprite.strokeColor = dd.tt.oc;
                            sprite.strokeWidth = dd.tt.os;
                            sprite.fontFace = dd.tt.f;*/
                        }
                    }
                    var quaternion = new THREE.Quaternion(dd.r[0], dd.r[1], dd.r[2], dd.r[3]);
                    var HID_SR = false;
                    if (dd.hf !== undefined) {
                        var material3 = new THREE.MeshBasicMaterial({
                            map: this.loader.load(dd.hf.ru),
                            transparent: true
                        });
                        var mesh2 = new THREE.Mesh(geometry, material3);
                        group.add(mesh2);
                        if (dd.hf.rk != null) {
                            var material3 = new THREE.MeshBasicMaterial({
                                map: this.loader.load(dd.hf.rk),
                                transparent: true
                            });
                            var geometry2 = new THREE.PlaneGeometry(dd.hf.rk_os[0], dd.hf.rk_os[1]);
                            var mesh3 = new THREE.Mesh(geometry2, material3);
                            mesh3.position.x += dd.hf.rk_os[2];
                            mesh3.position.y += dd.hf.rk_os[3];
                            group.add(mesh3);
                            HID_SR = true;
                        }
                    }
                    if (dd.hs !== undefined && !HID_SR) {
                        var hsr_g = dd.g[0] / dd.hs.os[3];
                        var geometry2 = new THREE.PlaneGeometry(hsr_g, hsr_g);
                        for (let sr = 1; sr <= dd.hs.sr; sr++) {
                            var material3 = new THREE.MeshBasicMaterial({
                                map: this.loader.load(sr <= 5 ? "/db/pjsk/images/ab/_/icon_degreeLv.png" : "/db/pjsk/images/ab/_/icon_degreeLv6.png"),
                                transparent: true
                            });
                            var mesh2 = new THREE.Mesh(geometry2, material3);
                            mesh2.position.x += dd.hs.os[0] + dd.hs.os[2] * ((sr - 1) % 5);
                            mesh2.position.y += dd.hs.os[1];
                            group.add(mesh2);
                        }
                    }
                    group.position.set(dd.p[0], dd.p[1], dd.p[2]);
                    group.scale.set(dd.s[0], dd.s[1], dd.s[2]);
                    group.rotation.setFromQuaternion(quaternion);
                    // group.translateZ(dd.l);
                    group.renderOrder = dd.l;
                    this.scene.add(group);
                })
                return false;
            })

            const camera_light = getConfigurations('prsk.custom_profile.light', `true`);
            if (camera_light == 'true') {
                var light = new THREE.PointLight(0xffffff, 1, 0);
                light.position.set(1, 1, 100);
                this.scene.add(light)
            }
            requestAnimationFrame(this.animate);
        }
        return null;
    }

    animate = (timestamp: number) => {
       /* this.stats.update();
        this.controls?.update();
        this.composer?.render(3000);*/
        
        const frameInterval = 1000 / 3;
        
        console.log('animate');
        this.renderer?.render(this.scene, this.camera);

        this.timeoutId = setTimeout(() => {
            requestAnimationFrame(this.animate);
        }, frameInterval);
    }
}