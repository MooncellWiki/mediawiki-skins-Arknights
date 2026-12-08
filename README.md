# Skin:Arknights — PRTS.wiki 明日方舟皮肤

基于 [PRTS Design 设计系统](https://github.com/MooncellWiki/prts-design)（prts-design）实现的 MediaWiki 1.43+ 皮肤，
结构参考 [Citizen](https://github.com/StarCitizenTools/mediawiki-skins-Citizen)：`SkinMustache` + PHP 组件 + Mustache 模板 + LESS + ResourceLoader 包模块。

- 终端（暗）/ 档案（亮）/ 跟随系统 三态主题，`<html class="skin-theme-clientpref-*">`，与 Vector 2022 / Minerva 同一套类名（`.skin-invert` `.notheme` `.mw-no-invert` 约定同样支持）
- **阅读设置**：页眉的眼镜图标拉出一张面板（同 Vector 2022 的「外观」菜单）——外观 · 章节折叠 · 字号 · 表格字号，另有 `Special:ReadingPreferences` 兜底；**章节折叠**补回原手机版 Minerva「点章节标题收起 / 展开」（见下文）
- **wikitext 侧栏**：`MediaWiki:MenuSidebar` 以当前页面为上下文解析后直接渲染进侧栏（VectorMenuSidebar 的皮肤原生实现，见下文）
- 页眉主行是与正文三列对齐的 **品牌 · 搜索 · 工具** 网格，不放站点级主导航（导航只由侧栏承担）
- 多层侧栏：桌面分支只飞出（悬停 / 点击 / 键盘）、不就地展开，侧栏高度固定；抽屉里任意深度展开、记忆、当前页路径自动展开
- 右侧粘性目录（scrollspy + 阅读进度 + 折叠），640–1400 收成正文右上角一枚独立的目录按钮（同 Vector 2022：平时在页面里，滚过后贴着页眉）+ 浮层，手机上入口在页眉里
- 响应式：≥1400 三栏 · ≥1120 双栏 · <1120 侧栏抽屉 + 页眉工具卡片 · <640 页眉合成一行
- Codex/OOUI/核心特殊页面/常用扩展（Echo、TabberNeue、WikiEditor、CodeMirror、ULS、Cargo、SMW …）的 skinStyles

## 安装

```bash
cd skins/
git clone https://github.com/MooncellWiki/mediawiki-skins-Arknights Arknights
```

`LocalSettings.php`：

```php
wfLoadSkin( 'Arknights' );
$wgDefaultSkin = 'arknights';          // 可选

// 必需：切到 MW 1.43 的新版标题 DOM。皮肤已声明 supportsMwHeading，但解析器要等站点
// 关掉 legacy DOM 才会输出 <div class="mw-heading"><h2>…</h2><span class="mw-editsection">…
// </span></div>。仍用 legacy DOM 的话，章节标题排版（编辑链接靠右）和「悬停标题才显形」
// 都会失效——那些规则全挂在 .mw-heading 上，而 legacy DOM 里根本没有这个元素。
$wgParserEnableLegacyHeadingDOM = false;

// PRTS：用 MediaWiki:MenuSidebar 作为侧栏（替代 Extension:VectorMenuSidebar 的作用）
$wgArknightsMenuSidebar = true;
```

改动 `$wgParserEnableLegacyHeadingDOM` 会改变解析产物，既有的解析缓存需要失效
（`$wgCacheEpoch` 或逐页 `action=purge`）才能看到效果。

无需 composer / npm 构建；ResourceLoader 直接编译 LESS 与 CSS。

## 配置

| 变量 | 默认 | 说明 |
|---|---|---|
| `$wgArknightsThemeDefault` | `'os'` | 访客未选择时的主题：`os` / `day`（档案·亮）/ `night`（终端·暗），也接受 `auto/light/dark` |
| `$wgArknightsThemeColor` | `'#0f0f10'` | `<meta name="theme-color">` |
| `$wgArknightsEnableThemeToggle` | `true` | 阅读设置里提供「外观」（主题）一项；关掉后只隐藏这一项，主题类照常按 `ThemeDefault` 输出 |
| `$wgArknightsMenuSidebar` | `false` | 渲染 `MediaWiki:MenuSidebar`（wikitext）为侧栏导航 |
| `$wgArknightsMenuSidebarMessage` | `'MenuSidebar'` | 侧栏 wikitext 所在的 MediaWiki 名字空间消息名 |
| `$wgArknightsMenuSidebarAfterMessage` | `'MenuSidebarAfter'` | 侧栏下方追加内容的消息名，`''` 关闭 |
| `$wgArknightsMenuSidebarHidePortlets` | `true` | 启用 MenuSidebar 时隐藏 `MediaWiki:Sidebar` 门户（工具箱与语言除外），与 VMS 行为一致 |
| `$wgArknightsShowPageTools` | `true` | 页面工具可见性：`true` / `false` / `'login'` / `'permission-edit'` 等 |
| `$wgArknightsShortUrl` | `''` | 页面短链接的 URL 模式，`$1` 为页面 ID（PRTS：`'/id/$1'`，路径按 `$wgCanonicalServer` 补全）。设了就在页面标题末尾出一枚「复制短链接」的链条图标（`a.ak-page-heading__shortlink`，在 h1 里、紧跟标题文字，脚本往 `#firstHeading` 追加的副标题排在它后面）：点击复制、图标变成对勾一下，不弹通知；`''` 关闭 |
| `$wgArknightsSidebarFlyout` | `true` | 桌面端侧栏分支以飞出层展示子项（不就地展开）；关掉后桌面也和抽屉一样就地展开 |
| `$wgArknightsTableOfContentsCollapseAtCount` | `28` | 标题数 ≥ 此值时目录默认折叠子节 |
| `$wgArknightsSearchPalette` | `true` | 页眉搜索换成悬浮命令面板；`false` 保留原表单与核心搜索建议 |
| `$wgArknightsSearchIndex` | `[]` | 面板本地即时索引的 Cargo 数据源（见下文），空数组关闭 |
| `$wgArknightsSearchIndexTTL` | `3600` | 索引缓存秒数（服务端 WAN + CDN/浏览器） |

站内可编辑的消息：

| 页面 | 用途 |
|---|---|
| `MediaWiki:MenuSidebar` / `MediaWiki:MenuSidebarAfter` | 侧栏（同 VMS 语法：`分组标题` 独立一行 / `*` 项 / `'''粗体'''` = 有子级的分组项 / `**` 子项，深度不限；支持 `{{#tsl:}}` `{{FULLPAGENAME}}` `{{PAGEID}}` `{{#widget:}}` 等） |
| `MediaWiki:Arknights-search-shortcuts` | 搜索面板空态的快捷入口（同 `MediaWiki:Sidebar` 的条目语法，见下） |
| `MediaWiki:Arknights-header-tagline` | 页眉/页脚站名下方的拉丁小字（如 `ARKNIGHTS WIKI`） |
| `MediaWiki:Arknights-footer-desc` / `-footer-tagline` | 页脚描述段 / 底栏一句话（wikitext，默认关闭） |
| `MediaWiki:Arknights-footer-links` | 页脚「关于」列之前的链接列（同 `MediaWiki:Sidebar` 语法，含分组标题，默认关闭，见下文「页脚链接列」） |
| `MediaWiki:Arknights-tagline-ns-<名字空间小写>` | 按名字空间在标题下方挂一行 tagline（页面有短描述时让位给短描述；都没有就不显示，不再回退到核心的「来自{{SITENAME}}」） |
| `MediaWiki:Arknights.css` / `MediaWiki:Arknights.js` | 皮肤专属站点样式/脚本（MediaWiki 自动加载） |

## 阅读设置与章节折叠

上游文档站 /chrome/prefs、/content/toc#章节折叠。页眉工具区铃铛左边一枚眼镜（`a.ak-header__prefs`，<1120 随工具进 ⋮ 卡片第一行），点开 `</header>` 后面的 `dialog.ak-prefs-panel`：≥640 贴页眉右下沿、非模态，≤639 页面正中、模态并锁滚动。原来页眉上常驻的三格外观开关收进了这里（`.ak-theme-toggle` 仍是组件，活动页 / 小工具放一枚照样能用）。

| 偏好（`<html>` 类 `<feature>-clientpref-<value>`） | 值（**粗体**为默认） | 作用 |
|---|---|---|
| `skin-theme` | **`os`**（`ThemeDefault`，不是 `os` 时另写 `<html data-akds-theme-default>` 给「恢复默认设置」用）/ `day` / `night` | 外观 |
| `ak-sections-on` | `on` / `off`；没设过是 **`auto`**（只在 ≤639 开，桌面 / 平板不出开关，Minerva 的范围） | 章节折叠开 / 关。面板上只有「开启 / 关闭」两格：设置存本机，手机上开、电脑上关各点各的；`auto` 没有自己的格，服务端不预勾，`client-prefs.js` 按当前视口亮其中一格，点了才存成 `on` / `off`。老值 `mobile` / `all` 读成 `auto` / `on` |
| `ak-sections` | **`expand`** / `collapse` | 开着时打开页面是展开还是收起（窄屏 + 收起 = 原 Minerva 的行为） |
| `ak-font-size` | `xsmall` 12 / `small` 14 / **`regular`** 16 / `large` 20 | `.mw-body-content` 里的字号令牌整体换档，页眉 / 侧栏 / 目录不动 |
| `ak-table-font-size` | **`auto`** / `xsmall` 12 | 表格单独一档（原手机版「正文正常、表格更小」） |

**值存在哪**：与主题一样，所有访客（登录与否）的选择都存在本机 `localStorage['mwclientpreferences']`（核心 clientPrefs cookie 的同一格式），`inline.js` 首帧前打到 `<html>` 上。面板与表单是上游共用的 `design-system/client-prefs.js`；它遇到 `<html>` 上已有该项的类时会交给 `mw.user.clientPrefs`，而本皮肤没开 `clientPrefEnabled`（核心不会把 cookie 读回来），登录用户调用还会直接抛错，所以 `clientPrefs.js` 把 `mw.user.clientPrefs.set` 换成写同一处 `localStorage` 的实现——小工具调用它也一样落到这里。

**存本机、不跟账号**（上游 /chrome/prefs「为什么存本机、不跟账号」）：这几项都是跟着这块屏幕的——字号在手机和大显示器上要的不是同一档，表格字号只在手机上才想缩，章节折叠在窄屏是导航、在宽屏是多余，「跟随系统」本身就只对当前设备有意义；Minerva 手机版的展开章节与字号本来也在 `localStorage`。所以登录了也不写用户选项（那会跨设备同步）。

**服务端**只给默认值，以及登录用户在无 JS 时提交 `Special:ReadingPreferences` 存下的 `mwclientpreferences` cookie（带 `$wgCookiePrefix`，与 `localStorage` 同一条 "feature-clientpref-value,…" 字符串，仍只在这个浏览器里）；本机 `localStorage` 里有值时以它为准。匿名访客不读 cookie，页面永远是默认类、照常进 CDN 缓存（登录用户的页面本来就不进 CDN 缓存）；匿名且无 JS 提交表单时只给一句说明（无处可存）。此前版本把无 JS 的提交存成了隐藏用户选项，现在不再读、也不再登记（`GetPreferences` 钩子已去掉），存下的值留在库里无害。原手机版的 `mf-font-size` **不迁移**：它的 `small` 是 MF 的「标准」档，三档都只改 `<p>` 的字号、只在手机版生效，`ak-font-size` 换的是整块正文的字号令牌、桌面也生效，几档对不上，迁过来反而会让在手机上调过字号的人桌面突然变样。

`Special:ReadingPreferences`（`includes/Special/`，不列在特殊页面列表里）：面板那份表单的完整版，同一个组件 + `templates/ReadingPreferences.mustache` 渲染。有 JS 时改了即生效、「保存」藏起，「恢复默认设置」就地重置、「返回」同源来路时 `history.back()`；无 JS 时真提交，登录用户只把改过的项写进 cookie（章节折叠停在 `auto` 时两格都没勾、不会提交），「恢复默认设置」清掉 cookie，302 回 `returnto` / `returntoquery`。

**章节折叠**是上游共用的 `design-system/sections.js`：`.mw-parser-output` 顶层每个 `.mw-heading2` 之后的内容包进 `section.ak-section`，标题文字前插一枚 + / −，收起 = `hidden="until-found"`（Ctrl+F、目录、页内锚点都能找到并自动展开）。关着时（默认的桌面 / 平板）照样包节，只是 `.mw-parser-output.ak-sections--off` 藏起开关、全部展开——**靠 `.mw-parser-output > X` 直接子选择器找内容的 Gadget / 页面样式要留意**。不折的页面：没有顶层 h2 的、首页、`.mw-parser-output[data-ak-sections="off"]`、`body.ak-no-sections`。编辑预览 / VE 保存后的重新渲染由 `sectionCollapse.js` 在 `wikipage.content` 钩子里再 `init`。需要 `$wgParserEnableLegacyHeadingDOM = false`（见「安装」）。

## 活动主题：头图 · 顶栏角饰 · 站标 · 主色

页眉与页脚是皮肤的「框」，在**两套主题下都是黑的**（官网导航栏 / 游戏主界面顶栏 / 干员档案页顶部黑边的框架语言），配色不读明暗主题，只读 `design-system/tokens.css §2d` 的 `--ak-chrome-*`。大活换皮不需要改选择器——现网 `ext.gadget.seventhStyle` 改的那几处（`body` 大图、`#mw-head` 左右底图、`.mw-wiki-logo`、侧栏分组渐变）都被抽成了接口变量，Gadget 或 `MediaWiki:Common.css` 只写变量即可，卸载即恢复：

```css
:root {
  --ak-theme-accent: #72a330;                       /* 页眉标语 / 悬停 / 外观开关选中项 / 搜索图标框、侧栏与目录分组条、页脚斜纹一起换 */
  --ak-keyart-image: url(//media.prts.wiki/…/kv.jpg);   --ak-keyart-h: 280px;   /* 头图 .ak-keyart：从页面顶端铺起，垫在页眉与版面背后、只留 72px 一小条；-h 是页眉之下那段画的高度 */
  --ak-chrome-bg: rgba(8, 9, 10, .8);                                           /* 可选：页眉玻璃调淡些让头图多透一点（默认 .9，别低于 .72） */
  --ak-chrome-image: url(//media.prts.wiki/…/headleft.png);
  --ak-chrome-image-position: left top;   --ak-chrome-texture: 0;               /* 可选：顶栏角饰（现网 PRTSheadleft 那种活动徽章 / 深色底纹），有角饰就关掉默认网点 */
  --ak-logo-image: url(//media.prts.wiki/…/logo.png);                           /* 站标（Chromium / WebKit 生效；Firefox 请改 $wgLogos） */
  --ak-canvas-image: url(//media.prts.wiki/…/bkg.png);  --ak-canvas-repeat: no-repeat;   /* 画布底纹 */
}
html.skin-theme-clientpref-night { --ak-keyart-image: url(//media.prts.wiki/…/kv-night.jpg); }   /* 头图 / 画布图要分昼夜就这样写；页眉本身两套主题同色，角饰与站标只需一套 */
```

完整变量表见 prts-design 文档站的「皮肤骨架 · 头图与主题接口」（/chrome/theming）与「色彩 · 页眉 / 头图 / 画布的主题接口」，可运行示例见上游 `packages/css/src/chrome/demo-theme.css`。四点注意：

- **页眉是压在头图上的一块均匀黑玻璃，版面也压在头图上**：头图从页面顶端铺起、垫在页眉与版面背后（CSS 负外边距，DOM 顺序不变），默认只在版面之上露 72px 一小条（`--ak-keyart-reveal`，各宽度相同，手机上也露；不超过画高），侧栏 / 页面标题 / 目录从那以下压在画上、不被整幅往下推；想多露一些调高它，想顶满设 0，= `-h` 即旧的横幅带。露出段会把侧栏往下推这么多——它的高度按吸顶位置算，矮窗口里首屏底下一截要滚一下才看得到，所以侧栏里在本皮肤另有去处的项不再占行（见下文「只给 Vector 看的项」）；站点公告也放在正文列里（`.ak-main__inner` 的第一项），不横在 `.ak-layout` 上面再推一截。`--ak-keyart-position` / `-size` 按「页眉 + 画高」整块取景。可读性不赌画面：页眉靠 `--ak-chrome-bg` 的 alpha，版面压住的那段靠一层画布色的纱（`--ak-keyart-veil`，默认 60%，别低于 50%）——所以头图不必自己压暗 / 洗白，也不要再裁一条「顶栏底图」从左缘渐入。`--ak-chrome-image` 画在玻璃**之上**、不被压暗，只放深色低对比的角饰 / 底纹，照片一律走 `--ak-keyart-image`。
- 接口变量里的 `url()` **必须写绝对地址**：Chromium 把自定义属性里的相对 `url()` 按「使用处」（`load.php`）解析，Firefox / WebKit 按「声明处」解析，相对地址两边指向不同目录。
- 只覆盖 `--ak-theme-accent` 时正文的链接 / 选中色不动，只有「框」在换；想连正文一起换，再覆盖 `--ak-accent`（亮 / 暗各写一次）。
- 头图上要放活动标题 / 倒计时，可往 `.ak-keyart__inner` 里塞内容（与页眉三列同宽，高度 = 露出段 `--ak-keyart-reveal`，默认 72px，放内容要调高）；`.ak-keyart` 默认带 `aria-hidden`，放可读内容时记得去掉。

### 页脚链接列（`MediaWiki:Arknights-footer-links`）

设计稿的页脚是品牌 + 三列链接（浏览 / 参与 / 关于）。「关于」列固定吃核心的 `#footer-places`（隐私政策 / 关于 / 免责声明，
加上 `SkinAddFooterLinks` 钩子追加的 ICP 备案号、手机版视图等），前面的列由这条消息决定，语法就是 `MediaWiki:Sidebar`
的（`Skin::addToSidebarPlain` 解析，所以那边能写的这边都能写）：

```wikitext
* 浏览
** 干员一览|干员
** 敌人一览|敌人
** 关卡一览|关卡
** 道具一览|道具
* 参与
** Help:编辑指南|编辑指南
** 模板文档|模板文档
** Special:RecentChanges|recentchanges
** portal-url|portal
```

分组标题与条目的两半都是「存在同名消息就当消息键、否则按字面」；目标是页面名或 URL，解析成 `-` 的条目跳过，
没有可用条目的分组整列不出。列数由内容定（`chrome/footer.css` 给品牌显式的 1.4fr、每个 `.ak-footer__col` 一条隐式 1fr），
≤639px 时链接列两两并排。整条消息写 `-`（i18n 默认）就只剩「关于」一列。与搜索快捷入口一样这里不是 wikitext，
没有模板与解析器函数；条目不带 `n-*` id，不会和侧栏里的同一链接撞 id。

### 页脚徽章（`$wgFooterIcons`）

徽章原样显示：26px 高、无底板、不灰度、不降透明、无悬停效果（只保留键盘焦点描边）。皮肤不改徽章本身——**换图与排序都由 `$wgFooterIcons` 决定**（核心按键序渲染分组），皮肤只负责把白描版素材放进 `resources/badge/`。

视觉稿的排法是：站点自己的徽章 → Powered by MediaWiki → Semantic MediaWiki → 许可；通用的三枚用白描版（由官方矢量重着色，文案与许可不变）——MW 自带的 `poweredby_mediawiki.svg` 与 SMW 的 `logo_footer.svg` 都是透明底黑字，在黑页脚上看不见。整份写下来就是：

```php
$badge = "$wgScriptPath/skins/Arknights/resources/badge";
$wgFooterIcons = [
  'sponsors' => [
    'mooncellproject' => [ 'src' => '//project.mooncell.wiki/project1.png', 'url' => '//project.mooncell.wiki', 'alt' => 'a Mooncell project' ],
    'horain'          => [ 'src' => '//static.prts.wiki/horain/90x32.min.png', 'url' => '//www.horain.net/', 'alt' => 'horain' ],
  ],
  'poweredby'    => [ 'mediawiki'        => [ 'src' => "$badge/mediawiki.svg", 'url' => 'https://www.mediawiki.org/', 'alt' => 'Powered by MediaWiki' ] ],
  'poweredbysmw' => [ 'semanticmediawiki' => [ 'src' => "$badge/smw.svg", 'url' => 'https://www.semantic-mediawiki.org/wiki/Semantic_MediaWiki', 'alt' => 'Powered by Semantic MediaWiki', 'class' => 'smw-footer' ] ],
  'copyright'    => [ 'copyright'         => [ 'src' => "$badge/cc-by-nc-sa.svg", 'url' => $wgRightsUrl, 'alt' => $wgRightsText ] ],
];
```

三点要注意：

- **必须整份赋值**，不能只 `$wgFooterIcons['sponsors'] = …` 追加：核心默认的键序是 `copyright` 在最前、`poweredby` 在后，追加只会排到末尾。
- 写了 `poweredbysmw` 就会**抢在 SMW 自己注册之前占位**——它见到该键已存在就不再注册（`SemanticMediaWiki/src/Setup.php`），所以顺序与图都归你管。
- `copyright` 显式写了 `src` 后，核心不再用 `$wgRightsIcon` 填充（它只在该项为空数组时才填）；换许可时记得同时换这里的图。

若某枚徽章只有浅底彩色版、在黑页脚上不好看，给 `#footer-icons` 加 `ak-footer__icons--plate` 可以恢复旧的浅色底板。

## 目录结构

```
skin.json                         注册：ValidSkinNames / ResourceModules / skinStyles / config
includes/
  SkinArknights.php               SkinMustache 子类：模板数据、<html> 阅读设置类、watch 星标搬到 views、菜单图标
  ReadingPreferences.php          阅读设置的登记表（偏好 / 值 / 消息 / 默认）与服务端取值（默认值 / 登录用户无 JS 时存的 cookie）
  Special/SpecialReadingPreferences.php  Special:ReadingPreferences（无 JS 兜底的表单页）
  Components/*.php                每块 UI 一个组件（Citizen 风格）：MainMenu / MenuSidebar / UserMenu /
                                  PageHeading / PageTools / TableOfContents / PageFooter / Footer / Menu / ReadingPreferences
  Menu/WikitextMenuParser.php     以当前页为上下文解析 MediaWiki 名字空间 wikitext，并把 RL 模块转发给 OutputPage
  Menu/MenuItemDecorator.php      把核心的 icon 键变成 <span class="ak-icon ak-icon--x">
  Menu/SearchShortcutsParser.php  MediaWiki:Arknights-search-shortcuts → 搜索面板空态的快捷入口
  Menu/FooterLinksParser.php      MediaWiki:Arknights-footer-links → 页脚「关于」列之前的链接列
  Hooks/SkinHooks.php             BeforePageDisplay（内联主题脚本）/ viewport / SkinPageReadyConfig
  Hooks/ResourceLoaderHooks.php   config.json / searchConfig.json
  Api/ApiArknightsSearchIndex.php 搜索面板的本地索引（Cargo → JSON，含服务端拼音）
templates/*.mustache              skin · Header · Header__logo · Search · ReadingPreferences · UserMenu · Menu ·
                                  Sidebar · PageHeader · PageTools · Indicators · TableOfContents(+__list/__line) ·
                                  PageFooter · Footer · SectionLinks · Link · IconSprite（生成物：设计系统的 SVG 图标 sprite）
resources/
  badge/                          页脚徽章的白描版（MediaWiki / SMW / CC BY-NC-SA，见下文「页脚徽章」）
  design-system/                  ← 从 prts-design/packages/css/src 原样同步，勿改：tokens.css · bridge-codex.css ·
                                  scope.css · base/ · components/ · decor/ · arknights/ · utilities.css · forced-colors.css ·
                                  chrome/（骨架层）· img/ · sidebar-tree.js · search-palette.js · client-prefs.js · sections.js
  design-system/fonts.css         ← 同上：122 条 @font-face（自托管 web 字体，见下文「字体」）
  design-system/fonts/            ← 同上：woff2 与各族授权全文（Noto Sans SC 101 片 + 5 族，≈5MB）
  mediawiki.less/                 mediawiki.skin.variables.less（Codex 令牌 → --ak-* 桥接）
  skins.arknights.styles/         MediaWiki 胶水 LESS：shell-glue（无 JS 真搜索表单 / 菜单卡片里的 MW 项 / 副标题 / 页脚描述）· base（站点通知等）·
                                  icons · menu-sidebar · mainpage · mediawiki-ui · message-box · dark-compat · notheme.generated · legacy-device-classes · print；
                                  chrome-palette.generated（页眉配色的 mixin，给加不上类的页眉浮层用，见下文）
  skins.arknights.scripts/        常驻：clientPrefs(阅读设置) · sectionCollapse(章节折叠) · dropdown · drawer · header · toc · backToTop · interactive ·
                                  scrollLock(抽屉/浮层共用的页面滚动锁) · sidebarTree ·
                                  searchLoader(搜索面板的懒加载存根) · search(面板关闭时的回退) · inline(<head>)
                                  懒加载 skins.arknights.search：searchPalette(数据源) · searchIndex(Cargo 索引)
skinStyles/                       核心 / OOUI / jQuery / 扩展 的皮肤覆盖
i18n/                             en · qqq · zh-hans · zh-hant · ja
Arknights.alias.php               特殊页面别名（阅读设置 / 閱讀設定 / 閲覧設定）
scripts/sync-design-system.sh     同步设计系统：拷贝 packages/css/src → 按 index.css 的顺序重写 skin.json 的逐文件列表 →
                                  抽取图标 sprite → 生成 .notheme 令牌重置与 .ak-chrome-palette() mixin
```

### ResourceLoader 模块与层序

设计系统的加载顺序只有一个来源：prts-design `packages/css/src/index.css`（及各层 `index.css`）的 `@import` 顺序。ResourceLoader 不跟 `@import`，所以 `skin.json` 里逐文件列出，由同步脚本展开写入；**MediaWiki 把皮肤 `styles` 里的模块按模块名字母序输出**，模块名就是层序：

| 模块 | 内容 | 谁加载 |
|---|---|---|
| `skins.arknights.base` | `SkinModule`（核心 normalize / content-body / interface-core … 特性）+ `bridge-codex.css`（Codex 令牌桥接）+ `base/skin-assets.css`（道具底框接口）+ `base/`（wikitext 产物与核心 UI 的排版） | 只有本皮肤 |
| `skins.arknights.components` | `tokens.css` + `scope.css`（作用域根）→ `components/` → `decor/` → `arknights/` → `utilities.css` → `forced-colors.css`，逐文件列出、**不带 `dependencies`**（带了就不是 style-only，进不了皮肤的 `styles`） | 本皮肤；**别的皮肤上 widget / 模板的入口**：`mw.loader.using( 'skins.arknights.components' )`，一个模块就齐（本皮肤上是空操作），根节点包 `class="ak-scope"` |
| `skins.arknights.fonts` | `fonts.css` | 本皮肤；别的皮肤要官网字体时另加 |
| `skins.arknights.icons` | OOUI 图标包（`.ak-icon--{name}`） | 本皮肤 |
| `skins.arknights.shell` | `chrome/`：皮肤骨架（页眉 / 头图 / 布局 / 侧栏 / 页面头 / 白纸 / 目录 / 页脚 / 外观开关 / 阅读设置 / 搜索面板 / 特殊页 / 响应式 + 打印），逐文件列出；哪些文件接进来由同步脚本里的 `ADOPTED_CHROME` 定（现在是全部 16 个） | 只有本皮肤 |
| `skins.arknights.styles` | `skin.less`：MediaWiki 胶水，压在骨架之上、排在最后——核心 / 扩展 UI、`.notheme` 生成物、无 JS 的真搜索表单、菜单卡片里 MW 特有的项（`li.selected` / `li.new` / 无图标占位）、`#contentSub`、首页 | 只有本皮肤 |
| `skins.arknights.tokens` | `tokens.css` + `scope.css`，**不进皮肤的 `styles`** | 别的皮肤上只要令牌（Gadget / 自写样式）时加载 |

对应 prts-design 骨架皮肤的 `skins.akds.base / components / fonts / shell / tokens`，只是前缀换成 `skins.arknights.`。设计系统里「在皮肤里」的标记就是 `body.skin-arknights`（MediaWiki 按皮肤名自动加的那个类）：`scope.css` 用 `:not(.skin-arknights *)` 区分别的宿主，`chrome/` 与 `base/print.css` 也按它写。

设计系统的文件 **只在 prts-design 里改**，然后运行 `scripts/sync-design-system.sh [path/to/prts-design]`。

## 字体：自托管

`skins.arknights.fonts`（`resources/design-system/fonts.css` + `fonts/`）在所有页面加载，是皮肤 `styles` 里独立的一项（只有 `@font-face`，排在哪都一样）。设计系统的字体链在 `tokens.css` 的 Typography 段，前两段都自托管，因此访客装没装字体看到的都是同一套：

| 角色 | 字族 | 来源 |
|---|---|---|
| 正文 `--ak-font-body` | Noto Sans SC 100–900 可变 | OFL；沿用 Google 的 101 片 `unicode-range` 切分，一页典型只下 5–15 片 |
| 展示 `--ak-font-display` | Novecento Sans Wide 500–800 → Bender → Oswald | Novecento 500–700 是完整字形（带 `lnum`：用展示字的规则都带 `font-variant-numeric: lining-nums`，数字与大写等高）；Novecento 800 与 Bender 取自明日方舟官网静态资源（**ASCII 子集**，`·` `»` `—` 等非 ASCII 逐字落到后面的 OFL 字体） |
| HUD 标签 / 数值 `--ak-font-label` | Bender 400/700 → Chakra Petch | 同上；Chakra Petch（OFL）接非 ASCII |
| 压缩 `--ak-font-condensed` | Oswald 200–700 可变 | OFL |
| 等宽 `--ak-font-mono` | —（系统等宽） | 不自托管，走各平台系统等宽字 |

- **来源**：各族的 `LICENSE` / `NOTICE.md` 随字体文件放在 `resources/design-system/fonts/<族>/`。上游 `prts-design/scripts/fetch-fonts.py` 负责生成，这里只做同步。
- **落盘 ≈5MB，但按需下载**：`font-display: swap` + `unicode-range` 分片，ResourceLoader 只重写 `url()` 不内联。上线后建议确认 CSSMin 没有动 `unicode-range`。
- **要关掉**（用户偏好 / Gadget / 低带宽）：把 `skins.arknights.fonts` 从 `skin.json` 的 `styles` 里去掉即可，字体链会自然退到装机字与系统字，排版不塌。
- **数字**：Bender 只做 HUD 层（徽章、面板数值、大字号；已通过上游脚本补全 `tnum` 等宽数字）。正文尺寸的连续数字（时间戳、差异行号、分页页数、表格数字列）走正文字体 + `font-variant-numeric: tabular-nums` —— Noto Sans SC 的数字本身等宽，而 Bender 在小字号常规字重下笔画偏细、斜杠 `0` 不易扫读。

## 表单控件

Widget / 小工具 / 模板里直接写裸 `<input>` `<select>` `<textarea>` `<button>` 即可，皮肤按设计系统的表单控件规范（文档站 /content/forms，实现在 `design-system/base/forms.css`）兜底：36px 定高、正文（`.mw-body-content`，即解析产物）的表格单元格内自动收到 30px 且**文字对齐跟随单元格**（`text-align: center` 的属性计算器里输入框也居中，`td.num` 右对齐的列里输入也右对齐）、主题化的焦点 / 只读 / 禁用 / 校验失败四态、iOS 上 <640px 提到 16px 防聚焦缩放。规则整组包在 `:where()` 里（零特指度），任何带 class 的控件——`.ak-input`、Codex 的 `.cdx-text-input__input`、OOUI 的 `.oo-ui-inputWidget-input`、模板自己的 class——都稳稳压在它上面。

因此 Widget 里针对旧皮肤的补丁（`.skin-minerva #calc input { border… }`、`width: calc(100% - .8em)` 之类）可以删掉，只保留 `width: 100%` 这类布局意图（控件已是 `border-box`）。要标签 / 帮助 / 错误文案、前后缀拼接、常显 − / + 步进、方舟风勾选开关，再用 `.ak-field` / `.ak-input-group` / `.ak-number` / `.ak-check` / `.ak-switch`。

## 搜索：悬浮命令面板

`$wgArknightsSearchPalette`（默认开）把页眉搜索框换成一块居中悬浮的面板，参考 Citizen 的 Command Palette，
但不引 Vue/Codex —— 核心是设计系统脚本 `resources/design-system/search-palette.js`（与 prts-design 预览共用），
皮肤侧只提供数据源。

- **渐进增强**：`templates/Search.mustache` 渲染的仍是真表单。面板挂载后表单被换成 `button.ak-search-trigger`，
  **表单本身连同 `#searchform` / `#searchInput` / `action` 一起搬进面板顶部** —— 依赖这些 id 的小工具照常工作，
  没有高亮项时回车仍是原生提交（= MediaWiki 的 Go）。无 JS 时表单直接提交到 `Special:Search`。
- **懒加载**：面板整包（设计系统核心 + 数据源 + 索引）54 KB 未压缩，拆成 `skins.arknights.search` 不进常驻 bundle。
  常驻的只剩 `searchLoader.js`（去掉注释约 3 KB）：悬停/触摸时 `mw.loader.using('skins.arknights.search')` 预取并在 `requestIdleCallback` 时静默挂载，
  聚焦/点击/按键则直接加载并打开（已经输入的字会带进面板）。
  这套之所以便宜，是因为**页眉那个真表单本身就是加载前的兜底** —— 模块没到之前它照样提交到 `Special:Search`，
  所以预取失败可以完全静默，只有用户主动点了才需要提示（`arknights-search-load-error`）。
  唯一的约束：挂载会把输入框搬走，所以光标在框里或框里有字时不做静默挂载，留给下一次主动打开一起做。
- 打开：点触发器 / 手机上的搜索图标 / 按 `/`、`Ctrl(⌘)K`、accesskey F。关闭：Esc（有字先清空，模式中先退出）、点遮罩、选中结果；手机 / 触屏上另有右上角的「取消」（桌面不放关闭按钮）。
- 空态显示最近访问（`localStorage['arknights-search-recent']`）与**站内可编辑的快捷入口**
  `MediaWiki:Arknights-search-shortcuts`（见下）；`/` 列出命令，`>` 动作 · `#` 分类 · `@` 用户 · `~` 文件。
- 面板开启时 `SkinHooks::onSkinPageReadyConfig()` 会把 `mediawiki.page.ready` 的 `search` 开关置 false
  （与 Vector 2022 同一做法）。核心是在搜索框**聚焦时**才懒加载 `mediawiki.searchSuggest` 的，不关掉的话
  它会挂到被搬进面板的那个 `#searchInput` 上、在面板里再画一份列表。
  注意不是 `Skin::getDefaultModules()` —— 1.43 里那里的 `'search'` 组本来就是空的。

数据源分三层，`search-providers` 逻辑在 `resources/skins.arknights.scripts/searchPalette.js`：

| 层 | 来源 | 说明 |
|---|---|---|
| 标题搜索 | `GET /rest.php/v1/search/title` | 与 Vector 2022 / Citizen 相同。`thumbnail` 需要 PageImages，`description` 需要短描述扩展；两者缺失时静默降级 |
| 本地即时索引 | `mw.hook( 'skin.arknights.search' )` | 见下节。给出中缀匹配、别名与拼音首字母 —— 核心标题搜索只能前缀匹配 |
| 模式 | Action API | `#` 分类（空查询＝本页所属）· `@` 用户 · `~` 文件（空查询不发请求：`gpssearch` 必填，空串会被 API 拒掉）；`>` 动作直接扫本页的 `#p-views #p-cactions #p-tb #p-personal` 与页面标签 |

### 快捷入口（`MediaWiki:Arknights-search-shortcuts`）

空态那排方块由这条消息决定，语法就是 `MediaWiki:Sidebar` 的条目语法去掉分组标题——一行一个 `* 目标|标签`，
最多取 8 条：

```wikitext
* mainpage|mainpage-description
* 干员一览|干员
* Special:RecentChanges|recentchanges
* https://www.mooncell.wiki|Mooncell主站
```

两半都是「存在同名消息就当消息键、否则按字面」：目标按内容语言解析（页面名或 URL），标签按界面语言。
目标或标签解析成 `-` 的那一行跳过，整条消息写 `-` 就完全不显示快捷入口。不填时用 i18n 默认值
（首页 / 最近更改 / 随机页面 / 帮助，与 MediaWiki 默认侧栏导航同一组链接）。

这里**不是 wikitext**：没有模板、解析器函数与魔术字。列表在服务端解析进 `skins.arknights.search` 的
`searchConfig.json`（`Menu/SearchShortcutsParser.php`），编辑消息即改变该文件内容，而 RL 正是按内容算模块版本，
所以缓存自动跟着走，不需要 `versionCallback`。改完不用清缓存，但客户端拿到新版本号要等 startup 模块的
HTTP 缓存过期（默认 5 分钟），自己测的时候按 Shift 刷新即可。

### 本地索引（Cargo）

没有 CirrusSearch 的中文 wiki 上，核心标题搜索只匹配标题**前缀**：搜「灰」出不来「银灰」，搜「yh」什么都没有。
`$wgArknightsSearchIndex` 把若干 Cargo 表拍平成一小段 JSON（`action=arknightssearchindex`），
客户端首次打开面板时取一次并存进 `localStorage`，之后每次击键都在内存里匹配，无网络往返。
条目里只有标题、别名、拼音与少量元数据，URL 由客户端 `mw.util.getUrl()` 现算 —— 预存 URL 会占掉三分之一
的体积，而真正上屏的只有十几行。

拼音由服务端用 PHP intl 的 `Transliterator`（`Han-Latin; Latin-ASCII`）算好：银灰 → `yh` / `yinhui`，
能天使 → `nts`，德克萨斯 → `dkss`。没装 intl 时索引照常可用，只是少了拼音这一路。

PRTS.wiki 的配置（表结构：`chara` 456 行、`item` 1369 行）：

```php
$wgArknightsSearchIndex = [
	[
		'id' => 'operator',
		'type' => 'operator',
		'labelMsg' => 'arknights-search-group-operator',
		'en' => 'Operators',
		'tables' => 'chara',
		'orderBy' => 'charId',
		'fields' => [
			'title' => '_pageName',
			'aliases' => [ 'en', 'jp' ],   // SilverAsh / シルバーアッシュ
			'class' => 'profession',
			'desc' => 'subProfession',
			'rarity' => 'rarity',
		],
		// chara.rarity 是 0-5，面板要 1-6 星（Cargo 不允许字段里写 rarity+1）
		'rarityOffset' => 1,
	],
	[
		'id' => 'item',
		'type' => 'item',
		'labelMsg' => 'arknights-search-group-item',
		'en' => 'Items',
		'tables' => 'item',
		'orderBy' => 'sortId',
		'fields' => [ 'title' => '_pageName', 'rarity' => 'rarity' ],
		'rarityOffset' => 1,
	],
];
```

每个分组接受 `tables` `fields` `where` `joinOn` `groupBy` `having` `orderBy` `limit` `rarityOffset`，
`fields.title` 必填。查询失败、Cargo 没装、表被改名 —— 任一情况都只是「没有本地索引」，不会影响面板本身。

小工具也可以自己接管这一层：`mw.hook( 'skin.arknights.search' ).fire( ( query ) => Group[] )`，
返回的结构与面板的 `providers.search()` 一致（`{ id, label, en, items: [ { label, url, desc, meta, … } ] }`）。

## MenuSidebar：VectorMenuSidebar 的皮肤原生实现

现网 `Extension:VectorMenuSidebar` 的做法：`BeforePageDisplay` 里把 `wfMessage('MenuSidebar')->parse()` 塞进页面末尾一个 `display:none` 的 `<div id="MenuSidebar">`，再用内联脚本在 `DOMContentLoaded` 时删除 `#mw-panel` 的门户、把 `#p-tb ul` 复制进 `#MSToolbox`、把整个 div 挪进 `#mw-panel`。

本皮肤把同一件事做成了组件（`ArknightsComponentMenuSidebar` + `WikitextMenuParser`）：

| | VectorMenuSidebar | Skin:Arknights |
|---|---|---|
| 解析 | `wfMessage()->parse()`，标题上下文靠 `$wgTitle` | `Parser::parse( $wikitext, $currentTitle, ParserOptions(interface) )`，显式以当前页为上下文，`{{FULLPAGENAME}}` `{{PAGEID}}` `{{NAMESPACENUMBER}}` `{{#tsl:}}` 全部可用 |
| 输出位置 | 页尾隐藏 div + 内联 JS 搬运 | 服务端直接渲染进 `aside.ak-sidebar > #mw-panel > nav#MenuSidebar`，无 JS 依赖、无闪动、无内联脚本（CSP 友好） |
| 工具箱 | 复制 `#p-tb ul` 到 `#MSToolbox` 后删除门户 | 工具箱作为标准门户 `#p-tb` 保留在侧栏中（`mw.util.addPortletLink('p-tb', …)` 继续可用），并带图标 |
| 样式 | `MediaWiki:MenuSidebar.css` 内联 `<style>` | 设计系统 `chrome/sidebar.css` + `chrome/sidebar-tree.css`（解析产物的 `p` / `ul` / `li > b` 结构上游本来就支持），皮肤只补 `common/menu-sidebar.less`；站点定制放 `MediaWiki:Arknights.css` |
| 交互 | CSS `:hover` 飞出 | `design-system/sidebar-tree.js`：桌面飞出（悬停 / 点击钉住 / 键盘，不就地展开，当前页路径只高亮）；抽屉里任意深度展开/收起 + `localStorage` 记忆 + 当前页路径自动展开 + 键盘 |
| 输出结构 | `p` / `ul` / `li > b` / `li > a` | 完全相同（HTML 由同一段 wikitext 解析得到），`#MenuSidebar` id 也保留 |
| 模板里的 TemplateStyles / 模块 | 丢失 | `ParserOutput` 的 modules / moduleStyles / jsConfigVars 转发到 OutputPage |
| 其他皮肤 | 只对 vector 生效 | 只对 arknights 生效；VMS 与本皮肤可以同时安装、互不干扰（各自检查 skin name） |

因此**无需改动 `MediaWiki:MenuSidebar` 的 wikitext** 即可迁移；`MediaWiki:MenuSidebarAfter` 同样支持。

### 只给 Vector 看的项

`MediaWiki:MenuSidebar` 是 Vector（VMS）与本皮肤共用的一页。有些项在本皮肤另有去处、在 Vector 下没有——「复制短链接」是标题末尾的链条图标（`$wgArknightsShortUrl`），「常用代码」「编辑指南」「探索」组等在页脚的链接列（`MediaWiki:Arknights-footer-links`）。这类项不靠皮肤隐藏，而是按皮肤读取：VectorMenuSidebar ≥ 0.1.0 优先读 `MediaWiki:MenuSidebar-vector`，那一页只有一行 `{{MediaWiki:MenuSidebar|vector=1}}`；共用的 `MediaWiki:MenuSidebar` 里把只给 Vector 的部分包进 `{{#if:{{{vector|}}}|…}}`。本皮肤直接解析 `MediaWiki:MenuSidebar`，`{{{vector|}}}` 为空，这些项根本不输出。菜单仍只有一份，机器人照旧只改这一页。

```wikitext
*[[上一项]]{{#if:{{{vector|}}}|*[[只给 Vector 的项]]}}          列表里的条件行接在上一行行尾（结果以 * 开头时解析器会自动另起一行；
                                                              单独占一行的话，条件不成立时留下的空行会把列表断成两个 <ul>）
{{#if:{{{vector|}}}|分组标题                                    整组（标题 + 列表）单独占一行
*[[组里的项]]}}
```

后续可评估的改进（尚未做，欢迎评估）：
1. **缓存**：现在与 VMS 一样每次请求都解析一次；可以按 (页面 ID, 用户语言, MenuSidebar 最后修改时间) 做 WAN 缓存，代价是模板变化（如 `{{MenuSidebarAutoEvents}}`）会有 TTL 延迟。
2. **VMS 退役**：Vector 皮肤上线期间两者并存；全站切到 Arknights 后 VMS 可以卸载。若希望在 Vector 上也用这套渲染，可以把 `WikitextMenuParser` 抽成一个小扩展给两边共用。
3. `#MSToolbox` id 未保留（工具箱现在就是 `#p-tb`）；若站点脚本/小工具依赖 `#MSToolbox`，需要改成 `#p-tb`。

## 首页

首页（`action=view`）的骨架由皮肤自己收敛，页面只写自己的区块——设计稿（prts-design `preview/home.html` 的「0. 页面级」段）里那几条**不必抄进 `MediaWiki:Common.css`**，皮肤已经做完：

| 首页上皮肤「少做」的事 | 实现 |
|---|---|
| 不显示标题 | `.ak-layout--mainpage .ak-page-heading` 只留给读屏器（`.ak-sr-only()`）——h1 仍是大纲的根，不是 `display: none` |
| 动作簇（讨论 / 历史 / 编辑 / ★ / 更多）保留并靠右 | `.ak-page-header__row { justify-content: flex-end }`——标题出流后它是这一行唯一的项，默认会滑到左边 |
| 正文不包白纸 | `.ak-body--mainpage`：无底色、无边框、无内边距（首页区块各自带容器，外层再套一张纸就是纸上贴纸） |
| 不把目录导轨让出去 | `.ak-layout--mainpage .ak-main` 保留 `--ak-content-max + --ak-toc-w + --ak-gutter` 的总宽，右缘与有目录的页面对齐；其它无目录页（`.ak-layout--no-toc`）仍收窄到阅读列 |
| 不出目录 | `toc-enabled` 在首页恒为假：右侧粘性目录与目录按钮都不渲染 |
| 命名空间小标 / 指示器 | `.ak-page-header__top:empty` 自动收起（首页在主名字空间；真放了 `<indicator>` 会照常显示，要藏就自己在 `MediaWiki:Common.css` 写一行） |

`MediaWiki:Mainpage-title` 置空的老办法仍然有效，且此时核心给出的是**空的** h1（`is-title-blank`）——没有页面工具时整条页面头收起。

页面自己那半边（生产环境）：结构 = `MediaWiki:首页` / `Template:首页` 的输出，**最外层标 `ak-not-prose`**（正文排版规则——标题色条、段距、列表符、链接色含 `:visited`——不进组件子树，见文档站 /foundations/principles#prose-not-prose）；区块样式 = `Template:首页/styles.css`（TemplateStyles）；轮播（Swiper）与时钟 / 周常倒计时 / 资源开放状态由 Gadget 按页加载。皮肤不依赖这些，`.ak-countdown` `.ak-panel` `.ak-op-card` 等组件样式已在设计系统层。

## 与设计系统的对应

- 骨架样式就是 prts-design 的 `packages/css/src/chrome/`（文档站「皮肤骨架」），经 `skins.arknights.shell` 逐文件加载；`templates/*.mustache` 按它的 DOM 契约输出（文档站 /guide/skin-template）。**在 wiki 上发现的视觉问题先看规则属于哪边**：能用类名和令牌描述的改上游 `chrome/` 再同步；只对 MediaWiki 的 DOM 或某个扩展才成立的，进 `common/shell-glue.less`。MW 皮肤比预览骨架多出来的几样（`.ak-page-heading` 包装 + tagline、`.mw-indicators`、diff 页放回「阅读」、目录折叠钮、抽屉抬头 `.ak-sidebar__head`、Echo 徽标 `.ak-header__notifications`、页脚列数由内容定）已经写进上游。
- **页眉主行（≥1120）**是 `var(--ak-sidebar-w) minmax(0,1fr) auto` 三列网格，`gap` 与 `.ak-layout` 同为 `--ak-gutter`：品牌盖着侧栏列，搜索从正文列左缘起（≤560px，与面包屑/标题同线），工具靠右。因此 ≥1680 的 `--ak-sidebar-w / --ak-toc-w: 268px` 覆盖写在 `:root` 而不是 `.ak-layout` 上，页眉与布局共用。页眉不放站点级主导航——它需要正文列，而侧栏在任何宽度下都已经渲染了一份。
- **页眉 / 页脚是黑色的「框」**，不随明暗主题变：`tokens.css` 先把 2c 终端（暗）整套令牌也挂在 `.ak-header` / `.ak-prefs-panel` 上，`chrome/header.css` 再把其中一部分重映射到 `--ak-chrome-*`（`--ak-fg` → `--ak-chrome-fg`、`--ak-accent` → `--ak-theme-accent` …）——重映射没点名的令牌（画布、状态色、红链、选区 …）因此也是暗色的值，不会从 `:root` 继承页面主题的；页眉里的按钮、搜索触发器、Echo 徽标、用户菜单、窄屏工具卡片因此自动是页眉配色，不必逐个写；页脚直接读 `--ak-chrome-bg-solid / -fg`。从工具区拉下、但挂在页眉外面的浮层也是页眉配色（上游文档站 /chrome/header「拉下来的浮层」）：阅读设置面板由上游在同一条重映射里点名；Echo 的两个通知弹层由 Echo 的 JS 建在 `<body>` 末尾、加不上类，`skinStyles/extensions/Echo/ext.echo.ui.desktop.less` 用同步脚本生成的 `.ak-chrome-palette()`（2c 暗色令牌 + 这条重映射 + Codex 令牌桥接；桥接也要重新声明，因为 Echo / OOUI 自己的规则读 `var(--background-color-base, …)`，不在弹层上重新声明就还是 `:root` 上按页面主题解析好的值）套到它们的选择器上——只抄重映射不够，亮色主题下展开的打包通知曾落回浅灰画布、白字看不清。框与位置也照阅读设置面板：1px 框 + 大阴影、不画顶部亮线、没有 OOUI 的小三角，贴页眉底线挂下来、右缘对齐工具区；开着的那个铃铛保持悬停底色（`header.js` 跟着弹层的 toggle 事件给它加 `.is-open`）。用户菜单「中文（中国大陆）」拉出的 ULS 语言菜单、它 ⚙ 打开的语言设置、设置里「…」再开的语言列表也一样（`skinStyles/extensions/UniversalLanguageSelector/`）：ULS 用 Codex 的 legacy 令牌（写死的十六进制，不读 CSS 变量），并给这几个面板打 `notheme skin-invert`（T365990），本皮肤对它的处理是「亮色令牌 + 暗色主题整块 invert()」；这里撤掉翻转、套 `.ak-chrome-palette()`，写死的颜色逐个改读令牌，pt 字号换到设计系统的字号阶梯上。只认这几个面板（ULS 自己的标记 / 「…」那层的 `.uls-search-wrapper-wrapper`），参数设置页、VisualEditor 里的 ULS 照旧跟主题。Echo 的通知行（`ext.echo.ui.less`）：未读 = 淡青底、已读 = 卡片底，弹层与 `Special:Notifications`（跟页面主题）同一套规则；打包通知（「…在 3 个页面被链接」「2 人感谢了您」、讨论页留言）展开后的子列表里，指针下只亮那一行，外面那条不跟着亮；空列表是卡片上一行居中的次要色字。活动主题的接口见上文「活动主题」。
- **页眉各宽度都只有一行**，始终贴顶、不随滚动收起：`.ak-local-nav`（「菜单」<1120、手机 ≤639 上多一个「本页目录」）不另起一行——上游只改 CSS，<1120 时 `.ak-header__inner` 与 `.ak-local-nav` 都 `display:contents`，子项排进 `.ak-header` 这一行，所以 `Header.mustache` 的 DOM 不动。1120–1400 与 ≥1400 是同一套三列网格（640–1400 目录入口不在页眉里，见下）；<1120 是 flex：◧ 菜单 · 品牌 · 搜索 · ⋮。代价是 Tab / 读屏顺序仍按 DOM（品牌 → 搜索 → 工具或 ⋮ → 菜单），与视觉顺序不一致。`common/shell-glue.less` 不给 `#searchform` 写 `margin: 0`——<1120 时上游用左右外边距把搜索框与品牌 / ⋮ 隔开，这里排在后面，一写就把它盖掉。
- **<1120 页眉**里的阅读设置（眼镜）、Echo 徽标、用户菜单收进 ⋮ 卡片。三者包在 `.ak-header__screen` 里：桌面 `display:contents`（子项直接进主行网格），窄屏变成 ⋮ 拉下、贴页眉右下沿的卡片（宽度随内容，最窄 240px）：第一行是眼镜 · 通知徽标（点眼镜开面板时卡片收起），下面用户菜单平铺、恒展开（`header.js` 在这一档把它的 `<details>` 置 `open` 并标 `data-ak-flat`，`dropdown.js` 据此不再把它当下拉收起；无 JS 时由 `::details-content` 桥接）。用户卡片的抬头 `a.ak-menu__head#pt-userpage` 就是去用户页的链接——`userpage` 一项在 `runOnSkinTemplateNavigationHooks()` 里从 `user-menu` 提出来，「个人工具」里不再重复，用户名只出现一次。开合是纯 CSS 的 `input.ak-nav-cb` + `label.ak-header__burger`（同目录按钮的 `.ak-toc-cb` 做法），所以无 JS 也能用；`header.js` 只补 Esc / 点卡片外 / 回到 ≥1120 时收起。这一档里点通知徽标不开 Echo 弹层（它挂在 `<body>` 的浮层里，会被卡片盖住），而是直接去 Special:Notifications：`header.js` 在捕获阶段拦下点击、不让它到达 Echo，徽标本来就是指向该页的链接。DOM 只有一份，`#p-personal` 与 `#pt-notifications-*` 不会重复。
- **<640 页眉**（52px）全是图标：◧ 菜单 · 品牌 ……… 目录 · 搜索 · ⋮。目录入口在手机上留在页眉里（`Header.mustache` 的 `label.ak-local-nav__toc[for=ak-toc-toggle]`，方点列表图标），不出浮动按钮——44px 的方块在这个宽度上会一直压着正文右上角；浮层固定在页眉下沿、拉满宽度，开着时锁页面滚动。它开合的是正文 `.ak-toc-dock` 里同一个 checkbox。
- **640–1400 的目录**收成一枚独立的按钮（`label.ak-toc-btn`：与右下角「回到顶部」同款的 44px 方块、同一列，图标是方点列表）+ 从它下面拉出的浮层，不在页眉里——参考 Vector 2022 的目录按钮：平时停在正文纸张的右上角（顶边与纸张的上框线平齐），往下滚就贴在页眉下沿跟着走。`skin.mustache` 里是 `.ak-toc-dock > input.ak-toc-cb + label.ak-toc-btn + aside.ak-toc`，紧跟页面标题：dock 是一条零高度的粘性锚（`position: sticky`，粘在页眉下沿再往下 12px 处），按钮与浮层绝对定位在它里面。不用 `position: fixed`——页面顶部那一角是状态指示器和动作簇，会被压住；dock 的层级比下拉低一档，「更多」卡片盖得住它。三者是兄弟，开合就是 `.ak-toc-cb:checked ~ .ak-toc`：纯 CSS，不依赖 `:has()` 也不依赖 JS。浮层 360px 定宽（≤639 拉满）、高不超过它的顶边到视口底（`100dvh`，不用 `100vh`——手机地址栏收放时那是「最大视口」，浮层底会被工具栏盖住却又不出内滚），内部由 `.ak-toc__inner` 滚。`toc.js` 只补收尾：点 dock 外 / Esc / 跳转后收起（手机页眉里那个 label 在 dock 之外，要放行）；把状态镜像到 `html.ak-toc-open` 让「回到顶部」让位、让手机页眉里的目录图标变色；dock 还没贴住页眉时把它比页眉低的那一截写进 `--_y`，浮层限高才对。
- **只有带遮罩或占满屏宽的层才锁页面滚动**：侧栏抽屉，以及手机（≤639）上的目录浮层与阅读设置面板（`scrollLock.js`，共用一把按持有者计数的锁；上游 `client-prefs.js` 经 `window.akdsScrollLock` 拿到它）。640–1400 的目录浮层、页眉 ⋮ 卡片、下拉菜单、≥1120 的侧栏导轨和它的飞出层（`.ak-flyout`）都没有遮罩，不锁页面，也不写 `overscroll-behavior: contain`——它在没有内滚时也会吞掉滚轮，指针停在上面页面就滚不动。锁的做法：`html.ak-scroll-lock` 是 `overflow: hidden`，不改滚动位置；有实体滚动条时同时写 `scrollbar-gutter: stable`，页面不会左右抖一下；两者都没有的老桌面浏览器退回拦 `wheel` / `touchmove` / 翻页键（浮层内真正可滚的元素放行），iOS 另外拦 `touchmove`。
- 图标有两套，共用 `.ak-icon`：皮肤骨架用 `skins.arknights.icons`（OOUI WikimediaUI 图标，`mask-image` + `currentColor`），类名 `<span class="ak-icon ak-icon--{name}">`，可用名称见 `includes/Menu/MenuItemDecorator.php::ICONS`（与 skin.json 保持同步）；模板 / Widget 按设计系统文档写的 `<svg class="ak-icon"><use href="#i-{name}"/></svg>` 取自页面顶部内联的 sprite（`templates/IconSprite.mustache`，同步脚本从上游抽取），图标名见文档站 /foundations/icons。
- 模板/TemplateStyles 中直接使用 `.ak-*` 组件与 `var(--ak-*)` 令牌，与预览页一致；`data-bind`/`.ak-tabs`/`.ak-phase-tabs` 等交互约定由 `interactive.js` 提供。
- 小工具可用的钩子：`mw.hook('skin.arknights.clientPrefs')`（任一阅读设置变化，参数 `( feature, value )`，主题也在内）、`mw.hook('skin.arknights.toast').fire(msg, type, title)`、`mw.hook('skin.arknights.sidebar').fire()`（侧栏内容变化后重新增强树）、`mw.hook('skin.arknights.search').fire(fn)`（注入搜索面板的本地即时索引）。

## 开发

```bash
scripts/sync-design-system.sh [path/to/prts-design]   # 同步设计系统；不给路径时在皮肤/MediaWiki 的相邻目录里找 prts-design
```

同步脚本做这几件事：整目录替换 `resources/design-system/`（上游 `packages/css/src/`，含 `chrome/`，不含示例活动主题 `demo-theme.css`）；按上游 `index.css` 展开的顺序重写 `skin.json` 里 `skins.arknights.base / components / fonts / shell / tokens` 的文件列表（模块定义与 `SkinModule` 特性仍手写；`shell` 只装脚本里 `ADOPTED_CHROME` 列出的 `chrome/` 文件）；从上游 `skin/templates/skin.mustache` 抽出 SVG sprite 写成 `templates/IconSprite.mustache`；由 `tokens.css` §2b 与 `bridge-codex.css` 生成 `common/notheme.generated.less`，由 `tokens.css` §2c / §2a′（挂着 `.ak-header` 的那两块）、`chrome/header.css` 里那条页眉配色重映射与 `bridge-codex.css` 依次生成 `chrome-palette.generated.less`（`.ak-chrome-palette()` mixin）。上游增删文件后只要重跑即可。

本地验证：把仓库放到 MediaWiki 的 `skins/Arknights`，`wfLoadSkin( 'Arknights' )`，打开 `?debug=2` 查看未压缩的 LESS 输出。改骨架前后可以拍计算样式快照比对（沙盒 prts-sandbox 直接挂载本仓库，Playwright 从旁边的 prts-design 里借）：

```bash
node scripts/style-snapshot.cjs capture /tmp/snap/before          # 改之前：22 个场景（首页 / 干员页 × 亮暗 × 1440 / 1280 / 1024 / 390，搜索面板 / 用户菜单 / 更多 / 目录浮层 / 抽屉 / 工具卡片 / 侧栏飞出）
node scripts/style-snapshot.cjs capture /tmp/snap/after           # 改之后
node scripts/style-snapshot.cjs diff /tmp/snap/before /tmp/snap/after --no-geometry   # 逐元素列出计算样式的差异；每个场景另有截图
```
LESS 注意：less.php 会尝试求值 CSS 的 `min()/max()`，需要写成 `~"min( 92vw, 360px )"`。
Mustache 注意：MediaWiki 的 LightnCandy 只把 `null` / `false` / 空数组当假值，`''` 在 `{{#x}}` 里为真 —— PHP 侧可选字符串请返回 `null`。

## 许可

GPL-3.0-or-later。游戏素材版权归鹰角网络所有。
