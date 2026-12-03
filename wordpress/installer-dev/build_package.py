import json,base64,re,hashlib,zipfile
from pathlib import Path
from bs4 import BeautifulSoup
root=Path(__file__).parent
out=root/'package/romero-core'
s=BeautifulSoup((root/'source-main.html').read_text(),'html.parser')
hero=s.select_one('.rc-banner img')['src']
(out/'assets/winter-banner.jpg').write_bytes(base64.b64decode(hero.split(',',1)[1]))
n=0
def ident():
 global n
 n+=1;return f'{n:07x}'
def w(kind,settings):return dict(id=ident(),elType='widget',widgetType=kind,settings=settings,elements=[])
def c(title,children,**settings):return dict(id=ident(),elType='container',isInner=False,settings=dict(_title=title,content_width='boxed',boxed_width=dict(unit='px',size=1320),flex_direction='column',**settings),elements=children)
def h(text,tag='h2'):return w('heading',dict(title=text,header_size=tag,title_color='#202124'))
def text(t):return w('text-editor',dict(editor='<p>'+t+'</p>'))
def btn(t,url):return w('button',dict(text=t,link=dict(url=url),background_color='#8B1026',button_text_color='#FFFFFF'))
def image(url,alt):return w('image',dict(image=dict(url=url,id=0,alt=alt),image_size='full'))
def template(name,content):
 d=dict(version='0.4',title=name,type='page',page_settings=dict(template='elementor_canvas'),content=content)
 (out/'templates'/f'{name}.json').write_text(json.dumps(d,ensure_ascii=False,indent=2))
slugs={'women':'women-clothing','coats':'women-coats-and-jackets','winter-sets':'women-winter-sets','jeans':'women-jeans','blouses':'women-blouses','tshirts':'women-t-shirts','hoodies':'women-hoodies-and-sweatshirts','dresses':'women-dresses','bags':'women-bags','sunglasses':'women-sunglasses','shoes':'women-shoes','necklaces':'women-necklaces','knitwear':'women-knitwear','sport-sets':'women-activewear-sets','accessories':'women-accessories','streetwear':'women-streetwear','casual':'women-casual-wear'}
def dest(href):
 slug=href.split('/')[-1].replace('.html','');return '/p-c/'+slugs.get(slug,'women-'+slug)+'/'
header=c('هدر رومرو',[h('ROMERO COLLECTION'),c('منوی اصلی',[btn('لباس زنانه',dest('women.html')),btn('ست زمستانی',dest('winter-sets.html')),btn('اوتلت','/outlet/'),btn('حساب کاربری','/my-account/'),btn('سبد خرید','/cart/')],flex_direction_mobile='column',flex_wrap='wrap')])
header['settings'].update(background_background='classic',background_color='#202124')
header['elements'][0]['settings']['title_color']='#FFFFFF'
cats=[]
for a in s.select('#romero-round-categories a')[1:]:
 cats.append(btn(a.get_text(' ',strip=True),dest(a['href'])))
body=[c('بنر زمستان',[image('{{ROMERO_ASSET:winter-banner.jpg}}','کالکشن زمستانی زنانه رومرو'),h('زمستان، به سبک تو','h1'),text('کالکشن جدید زنانه'),btn('مشاهدهٔ کالکشن',dest('winter-sets.html'))]),c('دسته‌های زنانه',cats,flex_wrap='wrap')]
body += [c('تازه‌های رومرو',[h('تازه‌های رومرو'),w('shortcode',dict(shortcode='[products limit="8" columns="4" orderby="date" order="DESC"]'))]), c('رگال سه‌بعدی',[h('ROMERO STYLE RACK'),text('این بخش پس از نصب ویجت اختصاصی رگال تکمیل می‌شود.')]),c('خرید بر اساس استایل',[h('استایلت را با رومرو بساز'),text('روی هر قسمت عکس بزن و آیتم‌های این استایل را کشف کن.')]),c('تخفیف‌دارها',[h('تخفیف‌دارها'),w('shortcode',dict(shortcode='[sale_products limit="8" columns="4"]'))])]
edits=[]
for a in s.select('#romero-style-edits .rs-photo'):
 img=a.find('img');edits.append(c(img.get('alt',''),[image(img['src'] if img['src'].startswith('http') else '{{ROMERO_SOURCE:'+img['src']+'}}',img.get('alt','')),btn(img.get('alt','دیدن کالکشن'),dest(a['href']))]))
body.append(c('کالکشن‌های رومرو',[h('از رومرو، برای استایل تو'),*edits]))
footer=c('فوتر رومرو',[h('ROMERO COLLECTION'),text('استایل خودت را زندگی کن.'),btn('تماس با رومرو','tel:+989381113867'),btn('اینستاگرام رومرو','https://instagram.com/romero__collection'),btn('فروشگاه','/shop/'),btn('درباره رومرو','/about-us/'),btn('ارتباط با ما','/contact-us/')])
template('romero-home', [header,*body,footer]);template('romero-header',[header]);template('romero-footer',[footer])
(out/'assets/source-manifest.json').write_text(json.dumps(dict(source='main/index.html',sha256=hashlib.sha256((root/'source-main.html').read_bytes()).hexdigest(),status='development',pending=['3D rack widget','shop-the-look widget','local media transfer','visual parity','responsive verification','WooCommerce import']),indent=2))
print('Generated 3 Elementor templates and bundled winter banner')
