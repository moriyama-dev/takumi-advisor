[English](README.md) | 日本語

# Takumi Advisor

**サイトの状態を見て、「こうすると、こう良くなります」とやさしい言葉で教える WordPress プラグインです。提案は、すべて無料でできるものだけです。**

[問題を報告](https://github.com/moriyama-dev/takumi-advisor/issues/new?labels=bug) · [要望を伝える](https://github.com/moriyama-dev/takumi-advisor/issues/new?labels=enhancement) · [Issues](https://github.com/moriyama-dev/takumi-advisor/issues)

![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)
![WordPress](https://img.shields.io/badge/WordPress-6.7%2B-21759B?style=flat&logo=wordpress&logoColor=white)
![License](https://img.shields.io/badge/License-GPLv2-blue?style=flat)
![Version](https://img.shields.io/badge/version-0.1.0-green?style=flat)

![次にするとよいことを3つ表示した画面](docs/screen.png)

画面の文言は、今のところ英語だけです。

---

## 作った理由

WordPress には「サイトヘルス」があり、診断のプラグインもたくさんあります。ただ、どれも「自動読み込みオプション」が何かを知っている人向けに書かれていて、助言の行き先が料金表になっていることも少なくありません。

Takumi Advisor は、サイトの持ち主で、本業は別にある人のためのものです。次にするとよいことを3つ挙げ、それぞれについて次のことを伝えます。

- **On your site（あなたのサイトでは）** — 見つけたこと。数えられるものは数字で
- **What you gain（良くなること）** — 手間をかける理由
- **How（やり方）** — 短い手順か、ボタン1つ

## 守っている決まり

| 決まり | 内容 |
|---|---|
| 無料 | 提案は、すべてお金を払わずにできます。アカウントの登録が要るものには、その印を付けます。 |
| 売り込まない | 有料版も広告もなく、ほかの管理画面には何も出しません。プラグインを勧めるときは選択肢を並べ、同じ作者のものにはそう書きます。 |
| 見たことだけを言う | 提案は、サイトで実際に見つけたことが元になっています。判断できないことは、出さないか、確認の形で書きます。 |
| 元に戻せる | ボタンがあるのは、完全に元に戻せる変更だけです。あとで誰かが設定を変えていたら、「元に戻す」はその設定に触りません。 |
| 外に送らない | ほかのサーバーとは通信しません。速さを測るために、サイトが自分のトップページを開くだけです。 |

## 見るところ

| 分野 | 項目 |
|---|---|
| サイトを守る | バックアップ · たまっている更新 · 自動更新 ⚡ · ログインの保護 · 使っていないプラグインとテーマ · 管理者の人数 · 新しいアカウントの権限 ⚡ · 外から見えるエラーの記録 |
| 見つけてもらう | 検索エンジンへの公開 ⚡ · 読めるアドレス ⚡ · 共有されたときの説明と画像 · Google Search Console · キャッチフレーズ |
| 速くする | 応答の速さとキャッシュ · 重い画像 · PHP のバージョン |
| 印象を良くする | https · 連絡先 · 画像の説明 · 見本のページ ⚡ · プライバシーポリシー · サイトアイコン · 最後の更新 |
| 手間を減らす | スパムコメント ⚡ · タイムゾーン |

⚡ はボタン1つででき、元に戻せます。

読めるアドレス（パーマリンク）は、Web サーバーが対応していないと使えません。そこでボタンは、実際に試します。切り替えて、新しいアドレスでページを開き、開けなければすぐに元のアドレスへ戻します。

## 変わったことが分かる

「Check again」を押すと、前回と比べます。ボタンでしたことも、自分の手でしたことも、「What you have achieved」に前後の数字つきで並びます。最初に見たときと今を比べる小さな表も出ます。

## インストール

WordPress 6.7 以降と PHP 7.4 以降が必要です。マルチサイトにはまだ対応していません。

すべてブラウザーでの操作なので、macOS・Windows・Ubuntu のどれでも手順は同じです。

1. [ソースの zip をダウンロード](https://github.com/moriyama-dev/takumi-advisor/archive/refs/heads/main.zip)します。
2. WordPress の管理画面で **プラグイン → プラグインを追加 → プラグインのアップロード** を開き、zip を選んで有効化します。
3. メニューの **Takumi Advisor** を開き、**Look at my site** を押します。

更新するときは、新しい zip で同じ操作をして、「アップロードしたもので現在のものを置き換える」を選びます。サーバーにシェルで入れるなら、clone しておくほうが更新は楽です。

```bash
cd wp-content/plugins
git clone https://github.com/moriyama-dev/takumi-advisor.git
# 更新するとき
git -C takumi-advisor pull
```

## 作り

| ファイル | 役目 |
|---|---|
| `includes/class-tkadvisor-checks.php` | 事実を集める。読むだけで、文章は保存しない |
| `includes/class-tkadvisor-page.php` | トップページを訪問者と同じ形で3回読み、真ん中の時間を採る |
| `includes/class-tkadvisor-advice.php` | 事実を提案にする（重要さ、手間、文章） |
| `includes/class-tkadvisor-options.php` | 勧めることのある無料プラグインと、その選び方の決まり |
| `includes/class-tkadvisor-fixes.php` | ボタン1つでする変更と、その戻し方 |
| `includes/class-tkadvisor-report.php` | 前回の結果、したこと、脇に置いたもの |
| `includes/class-tkadvisor-admin.php` | 画面 |

## 開発

すべて Docker の中で動きます。手元の環境には何もインストールしません。

```bash
bin/dev-site.sh up      # http://127.0.0.1:18090
bin/dev-site.sh test    # 通しの試験（グループごとに専用の WordPress を立てる）
bin/dev-site.sh check   # Plugin Check
bin/dev-site.sh clean   # 全部片付ける
bin/build.sh            # 配布用の zip
```

試験では、HTTP で本物のボタンを押します。URL の書き換えができない Web サーバー、訪問者に閉じたサイト、「する」と「元に戻す」のあいだに設定が変わった場合も含みます。勧めるプラグインが今も WordPress.org にあるかも確かめます。

## ライセンス

[GPL v2 以降](LICENSE)
