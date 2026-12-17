<?php
/**
 * v5 "About Steam" page (index.php?area=about - the header's ABOUT item and
 * the 2011+ "Install Steam" button), from archived_steampowered/2010/about.html
 * (June 2010) and archived_steampowered/2011/about.html (Oct 2011: Mac
 * installer link and Mac system requirements). The install links use the
 * steam_install_url setting ({{ steam_install_url() }}). Rendered in the theme's
 * layouts/about.twig (global header, quilt background, v5 footer). Rows are
 * [slug, page_name, title, content, theme scope, template]; installed by
 * sql/install_legacy_pages.php.
 */
return [
    ['about', 'about', 'About Steam', <<<'HTML'
<div id="main" class="quiltbg">
	<div id="main_content">
		<h1 style="margin-top: 18px;">Steam, The Ultimate Online Game Platform</h1>
		
		<div id="about_header_area">
			<div id="about_monitor_ctn">
				<img src="./images/v5/about/monitor.png">
			</div>
			
			<div class="leftcol">
				&nbsp;
			</div>
			<div class="rightcol" id="about_monitor_right">
				<div class="block">
					<div class="block_flipped_gradient"></div>				
					<div class="block_content block_content_inner">
						<div id="about_install_steam">
							<a href="{{ steam_install_url() }}" id="about_install_steam_link">
								Install Steam Now							</a>
							<div id="about_install_steam_desc">
								Free 1.5 MB Download							</div>
						</div>
						
						<p>System Requirements</p>
						<p id="sys_reqs">Windows XP, Vista, or 7<br>512 MB RAM<br>1 Ghz or faster processor<br>1GB HD space (recommended)<br>Internet connection (broadband recommended)</p>
						
						<p>If you are not sure your computer meets these system requirements, please check with your computer manufacturer.</p>
						
					</div>
				</div>
			</div>
			<div style="clear: both;"></div>
		</div>
		
		<div class="leftcol">
		
			<div class="about_features">
			
			
				<div class="about_rule"></div>
				<img class="about_features_img_left" src="./images/v5/about/tour_gridview.jpg">
				<h3>Instantly access your favorite games</h3>
				<p>Over 1,100 games are available to purchase, download, and play from any computer. Check out the new releases, indie hits, casual favorites and everything in between.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_right" src="./images/v5/about/tour_friends.jpg">
				<h3>Join the Steam Community</h3>
				<p>Find someone to play with, meet up with friends, connect with groups of similar interests, and host and join chats, matches, and tournaments.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_left" src="./images/v5/about/tour_chat.jpg">
				<h3>Chat with your friends while gaming</h3>
				<p>See when your friends are online or playing games and easily join the same games together. Chat with your buddies, or use your microphone to communicate in any game.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_right" src="./images/v5/about/tour_downloads.jpg">
				<h3>Automatic game updates</h3>
				<p>Hunting for patches and downloading from unorganized web sites is so twentieth-century. On Steam, your games stay up-to-date by themselves. No hassles.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_left" src="./images/v5/about/tour_deals.jpg">
				<h3>Enjoy Steam-only special offers</h3>
				<p>From pre-release discounts to free-play weekends, Steam delivers what gamers value most.</p>
				<div style="clear: both;"></div>
				
				<br><br><br><br>
				
				<h2>Plus, coming soon:</h2>
				<div class="about_rule" style="margin-top: 0px;"></div>
				<img class="about_features_img_right" src="./images/v5/about/tour_mac.jpg">
				<h3>Play your favorite games on your Mac</h3>
				<p>Steam brings PC&rsquo;s biggest gaming platform to the Mac! Download your games to your mac, play against your PC friends in multiplayer games.</p>
				<div style="clear: both;"></div>
				
			</div>
		</div>
		<div style="clear: both;"></div>
	</div>
</div>
HTML, '2010', 'about.twig'],
    ['about', 'about', 'About Steam', <<<'HTML'
<div id="main" class="quiltbg">
	<div id="main_content">
		<h1 style="margin-top: 18px;">Steam, The Ultimate Online Game Platform</h1>
		
		<div id="about_header_area">
			<div id="about_monitor_ctn">
				<img src="./images/v5/about/monitor.png">
			</div>
			
			<div class="leftcol">
				&nbsp;
			</div>
			<div class="rightcol" id="about_monitor_right">
				<div class="block">
					<div class="block_flipped_gradient"></div>				
					<div class="block_content block_content_inner">
						<div id="about_install_steam_block">
							<div id="about_install_steam">
								<a href="{{ steam_install_url() }}" id="about_install_steam_link">
									Install Steam Now								</a>
								<div id="about_install_steam_desc">
									Free 1.5 MB Download.								</div>
							</div>
							
							<p>
																	Also available for <a href="{{ steam_install_url() }}">Mac</a>.															</p>
						</div>
						
						<p>System Requirements</p>
						<p id="sys_reqs">Windows XP, Vista, or 7<br>
											512 MB RAM<br>
											1 Ghz or faster processor<br>
											<br>
											Intel Mac, OS X version Leopard 10.5.8, Snow Leopard 10.6.3, or later.<br>
											Two-button mouse strongly recommended<br>
											<br>
											1GB HD space (recommended)<br>
											Internet connection (broadband recommended)</p>
						
					</div>
				</div>
			</div>
			<div style="clear: both;"></div>
		</div>
		
		<div class="leftcol">
		
			<div class="about_features">
			
			
				<div class="about_rule"></div>
				<img class="about_features_img_left" src="./images/v5/about/tour_gridview.jpg">
				<h3>Instantly access your favorite games</h3>
				<p>Over 1,100 games are available to purchase, download, and play from any computer. Check out the new releases, indie hits, casual favorites and everything in between.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_right" src="./images/v5/about/tour_friends.jpg">
				<h3>Join the Steam Community</h3>
				<p>Find someone to play with, meet up with friends, connect with groups of similar interests, and host and join chats, matches, and tournaments.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_left" src="./images/v5/about/tour_chat.jpg">
				<h3>Chat with your friends while gaming</h3>
				<p>See when your friends are online or playing games and easily join the same games together. Chat with your buddies, or use your microphone to communicate in any game.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_right" src="./images/v5/about/tour_downloads.jpg">
				<h3>Automatic game updates</h3>
				<p>Hunting for patches and downloading from unorganized web sites is so twentieth-century. On Steam, your games stay up-to-date by themselves. No hassles.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_left" src="./images/v5/about/tour_deals.jpg">
				<h3>Enjoy Steam-only special offers</h3>
				<p>From pre-release discounts to free-play weekends, Steam delivers what gamers value most.</p>
				<div style="clear: both;"></div>
				
				
				<div class="about_rule"></div>
				<img class="about_features_img_right" src="./images/v5/about/tour_mac.jpg">
				<h3>Play your favorite games on your Mac</h3>
				<p>Steam brings PC&rsquo;s biggest gaming platform to the Mac! Download your games to your mac, play against your PC friends in multiplayer games.</p>
				<div style="clear: both;"></div>
				
			</div>
		</div>
		<div style="clear: both;"></div>
	</div>
</div>
HTML, '2011,2012', 'about.twig'],
];
