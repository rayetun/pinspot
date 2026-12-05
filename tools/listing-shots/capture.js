/**
 * Capture raw screens from a local development site for the WordPress.org
 * listing screenshots.
 *
 *   node capture.js <jobs.json> [name,name...]
 *
 * Run it from the plugin's repo, so puppeteer-core resolves from its
 * node_modules (@wordpress/scripts brings it in). Set CHROME=<path> if Chrome
 * or Edge is not in one of the usual places.
 *
 * jobs.json:
 * {
 *   "base":    "http://my-site.local",       // the local dev site
 *   "header":  "X-Listing-Shots",            // sent on every request; shots-isolate.php keys on it
 *   "cookies": "cookies.json",               // from auth-cookies.php; needed for "admin": true jobs
 *   "out":     "raw",                        // where <name>.png lands, relative to jobs.json
 *   "css":     "",                           // added to every page
 *   "tidy":    { "strip": "...", "names": [ [ "from", "to" ] ], "swapImages": "...", "neutralImage": "..." },
 *   "jobs": [ {
 *     "name": "month", "url": "/calendar/", "w": 1440, "h": 1000, "scale": 2,
 *     "admin": false, "mobile": false, "dark": false, "full": false,
 *     "wait": ".selector", "settle": 800, "css": "...",
 *     "steps": [ { "click" | "hover" | "focus" | "hoverText"+"text" | "type"+"text" | "press" | "eval" | "canvasClick"+"nth" | "waitFor" | "goto", "sleep": 500 } ],
 *     "clip": { "x": 0, "y": 0, "w": 800, "h": 600 } | "clipEval": "(()=>({x,y,width,height}))()" | "selector": ".element"
 *   } ]
 * }
 */
const fs = require( 'fs' );
const path = require( 'path' );

const puppeteer = require( require.resolve( 'puppeteer-core', { paths: [ process.cwd(), __dirname ] } ) );
const TIDY = require( './tidy.js' );

const CHROME =
	process.env.CHROME ||
	[
		'C:/Program Files/Google/Chrome/Application/chrome.exe',
		'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
		'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
		'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
		'/usr/bin/google-chrome',
		'/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
	].find( ( p ) => fs.existsSync( p ) );

// Hide the toolbar and the text caret, which otherwise blinks into a capture.
const BASE_CSS = `
#wpadminbar{display:none!important}
html.wp-toolbar{padding-top:0!important}
html{margin-top:0!important}
*{caret-color:transparent!important}
`;

const [ , , jobsFile, only ] = process.argv;
if ( ! jobsFile ) {
	console.error( 'usage: node capture.js <jobs.json> [name,name...]' );
	process.exit( 1 );
}
if ( ! CHROME ) {
	console.error( 'No Chrome or Edge found. Set CHROME=<path to the browser>.' );
	process.exit( 1 );
}

const dir = path.dirname( path.resolve( jobsFile ) );
const config = JSON.parse( fs.readFileSync( jobsFile, 'utf8' ) );
const base = config.base.replace( /\/$/, '' );
const host = new URL( base ).hostname;
const outDir = path.resolve( dir, config.out || 'raw' );
const jobs = config.jobs.filter( ( j ) => ! only || only.split( ',' ).includes( j.name ) );
const cookies = config.cookies && fs.existsSync( path.resolve( dir, config.cookies ) )
	? JSON.parse( fs.readFileSync( path.resolve( dir, config.cookies ), 'utf8' ) )
	: [];

( async () => {
	const browser = await puppeteer.launch( {
		executablePath: CHROME,
		headless: 'new',
		args: [ '--force-color-profile=srgb', '--font-render-hinting=none', '--hide-scrollbars' ],
	} );
	fs.mkdirSync( outDir, { recursive: true } );

	for ( const job of jobs ) {
		const ctx = await browser.createBrowserContext();
		const page = await ctx.newPage();
		const tidy = () => page.evaluate( TIDY, config.tidy || {} );

		if ( config.header ) {
			await page.setExtraHTTPHeaders( { [ config.header ]: '1' } );
		}
		await page.emulateMediaFeatures( [
			{ name: 'prefers-reduced-motion', value: 'reduce' },
			{ name: 'prefers-color-scheme', value: job.dark ? 'dark' : 'light' },
		] );
		await page.setViewport( {
			width: job.w || 1440,
			height: job.h || 900,
			deviceScaleFactor: job.scale || 2,
			isMobile: !! job.mobile,
			hasTouch: !! job.mobile,
		} );
		if ( job.admin ) {
			if ( ! cookies.length ) console.log( job.name, 'needs cookies: run auth-cookies.php first' );
			await page.setCookie( ...cookies.map( ( c ) => ( { name: c.name, value: c.value, domain: host, path: '/' } ) ) );
		}

		const url = job.url.startsWith( 'http' ) ? job.url : base + job.url;
		try {
			await page.goto( url, { waitUntil: 'networkidle0', timeout: 120000 } );
		} catch ( e ) {
			console.log( job.name, 'goto:', e.message );
		}
		if ( job.wait ) {
			await page.waitForSelector( job.wait, { timeout: 60000 } ).catch( () => console.log( job.name, 'never saw', job.wait ) );
		}
		await page.addStyleTag( { content: BASE_CSS + ( config.css || '' ) + ( job.css || '' ) } );
		await tidy();

		for ( const s of job.steps || [] ) {
			try {
				if ( s.click ) await page.click( s.click );
				if ( s.hover ) await page.hover( s.hover );
				if ( s.hoverText ) {
					// Hover the first element matching a selector whose text contains s.text.
					const box = await page.evaluate( ( sel, t ) => {
						const el = [ ...document.querySelectorAll( sel ) ].find( ( e ) => e.textContent.includes( t ) );
						if ( ! el ) return null;
						el.scrollIntoView( { block: 'center' } );
						const r = el.getBoundingClientRect();
						return { x: r.x + r.width / 2, y: r.y + r.height / 2 };
					}, s.hoverText, s.text );
					if ( box ) await page.mouse.move( box.x, box.y );
					else console.log( job.name, 'hoverText found nothing for', s.text );
				}
				if ( s.focus ) await page.focus( s.focus );
				if ( s.type ) await page.type( s.type, s.text, { delay: 5 } );
				if ( s.press ) await page.keyboard.press( s.press );
				if ( s.eval ) await page.evaluate( s.eval );
				if ( s.canvasClick ) {
					// The block editor's canvas is an iframe and Gutenberg selects on
					// real pointer events, so a synthetic .click() does nothing. Work
					// out where the element sits in page coordinates and click there.
					const pt = await page.evaluate( ( sel, nth ) => {
						const fr = document.querySelector( 'iframe[name="editor-canvas"]' );
						if ( ! fr ) return null;
						const f = fr.getBoundingClientRect();
						const el = fr.contentDocument.querySelectorAll( sel )[ nth || 0 ];
						if ( ! el ) return null;
						const r = el.getBoundingClientRect();
						return { x: f.x + r.x + r.width / 2, y: f.y + r.y + r.height / 2 };
					}, s.canvasClick, s.nth || 0 );
					if ( pt ) await page.mouse.click( pt.x, pt.y );
					else console.log( job.name, 'canvasClick found nothing for', s.canvasClick );
				}
				if ( s.waitFor ) await page.waitForSelector( s.waitFor, { timeout: 30000 } );
				if ( s.goto ) await page.goto( base + s.goto, { waitUntil: 'networkidle0', timeout: 120000 } );
			} catch ( e ) {
				console.log( job.name, 'step failed', JSON.stringify( s ), e.message.split( '\n' )[ 0 ] );
			}
			await new Promise( ( r ) => setTimeout( r, s.sleep || 500 ) );
			await tidy();
		}

		await page.evaluate( () => document.fonts && document.fonts.ready );
		await new Promise( ( r ) => setTimeout( r, job.settle || 800 ) );
		await tidy();

		const out = path.join( outDir, job.name + '.png' );
		const opts = { path: out, type: 'png' };
		if ( job.full ) opts.fullPage = true;
		if ( job.clipEval ) {
			const r = await page.evaluate( job.clipEval );
			if ( r ) job.clip = r;
			else console.log( job.name, 'clipEval returned nothing; taking the viewport' );
		}
		if ( job.clip ) {
			opts.clip = { x: job.clip.x, y: job.clip.y, width: job.clip.w || job.clip.width, height: job.clip.h || job.clip.height };
		}
		try {
			const el = job.selector ? await page.$( job.selector ) : null;
			if ( job.selector && ! el ) console.log( job.name, 'no element for', job.selector, '; taking the viewport' );
			if ( el ) await el.screenshot( { path: out } );
			else await page.screenshot( opts );
			console.log( 'saved', path.relative( process.cwd(), out ) );
		} catch ( e ) {
			console.log( job.name, 'screenshot failed', e.message.slice( 0, 200 ) );
		}
		await ctx.close();
	}
	await browser.close();
} )().catch( ( e ) => {
	console.error( e );
	process.exit( 1 );
} );
