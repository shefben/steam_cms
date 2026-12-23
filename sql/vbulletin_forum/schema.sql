/*!999999\- enable the sandbox mode */ 
DROP TABLE IF EXISTS `access`;
CREATE TABLE `access` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `accessmask` smallint(5) unsigned NOT NULL DEFAULT 0,
  UNIQUE KEY `userid` (`userid`,`forumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `action`;
CREATE TABLE `action` (
  `actionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `routeid` int(10) unsigned NOT NULL,
  `packageid` int(10) unsigned NOT NULL,
  `controller` varbinary(50) NOT NULL,
  `useraction` varchar(50) NOT NULL,
  `classaction` varbinary(50) NOT NULL,
  PRIMARY KEY (`actionid`),
  UNIQUE KEY `useraction` (`routeid`,`useraction`),
  UNIQUE KEY `classaction` (`packageid`,`controller`,`classaction`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `activitystream`;
CREATE TABLE `activitystream` (
  `activitystreamid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `data` mediumtext NOT NULL,
  `contentid` int(10) unsigned NOT NULL DEFAULT 0,
  `typeid` int(10) unsigned NOT NULL DEFAULT 0,
  `action` enum('create','edit','delete') NOT NULL DEFAULT 'create',
  `score` decimal(13,3) NOT NULL DEFAULT 0.000,
  PRIMARY KEY (`activitystreamid`),
  KEY `score` (`score`,`dateline`),
  KEY `dateline` (`dateline`),
  KEY `typeid` (`typeid`,`dateline`),
  KEY `typeid_2` (`typeid`,`score`,`dateline`),
  KEY `contentid` (`contentid`,`typeid`),
  KEY `userid` (`userid`,`dateline`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `activitystreamtype`;
CREATE TABLE `activitystreamtype` (
  `typeid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `packageid` int(10) unsigned NOT NULL,
  `section` char(25) NOT NULL DEFAULT '',
  `type` char(25) NOT NULL DEFAULT '',
  `enabled` smallint(6) NOT NULL DEFAULT 1,
  PRIMARY KEY (`typeid`),
  UNIQUE KEY `section` (`section`,`type`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `ad`;
CREATE TABLE `ad` (
  `adid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `adlocation` varchar(250) NOT NULL DEFAULT '',
  `displayorder` int(10) unsigned NOT NULL DEFAULT 0,
  `active` smallint(5) unsigned NOT NULL DEFAULT 0,
  `snippet` mediumtext DEFAULT NULL,
  PRIMARY KEY (`adid`),
  KEY `active` (`active`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `adcriteria`;
CREATE TABLE `adcriteria` (
  `adid` int(10) unsigned NOT NULL DEFAULT 0,
  `criteriaid` varchar(250) NOT NULL DEFAULT '',
  `condition1` varchar(250) NOT NULL DEFAULT '',
  `condition2` varchar(250) NOT NULL DEFAULT '',
  `condition3` varchar(250) NOT NULL DEFAULT '',
  PRIMARY KEY (`adid`,`criteriaid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `adminhelp`;
CREATE TABLE `adminhelp` (
  `adminhelpid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `script` varchar(50) NOT NULL DEFAULT '',
  `action` varchar(25) NOT NULL DEFAULT '',
  `optionname` varchar(100) NOT NULL DEFAULT '',
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 1,
  `volatile` smallint(5) unsigned NOT NULL DEFAULT 0,
  `product` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`adminhelpid`),
  UNIQUE KEY `phraseunique` (`script`,`action`,`optionname`)
) ENGINE=MyISAM AUTO_INCREMENT=9233 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `administrator`;
CREATE TABLE `administrator` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `adminpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `navprefs` mediumtext DEFAULT NULL,
  `cssprefs` varchar(250) NOT NULL DEFAULT '',
  `notes` mediumtext DEFAULT NULL,
  `languageid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `dismissednews` text DEFAULT NULL,
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `adminlog`;
CREATE TABLE `adminlog` (
  `adminlogid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `script` varchar(20) NOT NULL DEFAULT '',
  `action` varchar(20) NOT NULL DEFAULT '',
  `extrainfo` varchar(200) NOT NULL DEFAULT '',
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  PRIMARY KEY (`adminlogid`),
  KEY `script_action` (`script`,`action`)
) ENGINE=MyISAM AUTO_INCREMENT=417573 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `adminmessage`;
CREATE TABLE `adminmessage` (
  `adminmessageid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `varname` varchar(250) NOT NULL DEFAULT '',
  `dismissable` smallint(5) unsigned NOT NULL DEFAULT 0,
  `script` varchar(50) NOT NULL DEFAULT '',
  `action` varchar(20) NOT NULL DEFAULT '',
  `execurl` mediumtext NOT NULL,
  `method` enum('get','post') NOT NULL DEFAULT 'post',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('undone','done','dismissed') NOT NULL DEFAULT 'undone',
  `statususerid` int(10) unsigned NOT NULL DEFAULT 0,
  `args` mediumtext DEFAULT NULL,
  PRIMARY KEY (`adminmessageid`),
  KEY `script_action` (`script`,`action`),
  KEY `varname` (`varname`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `adminutil`;
CREATE TABLE `adminutil` (
  `title` varchar(50) NOT NULL DEFAULT '',
  `text` mediumtext NOT NULL,
  PRIMARY KEY (`title`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `album`;
CREATE TABLE `album` (
  `albumid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `createdate` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpicturedate` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` int(10) unsigned NOT NULL DEFAULT 0,
  `title` varchar(100) NOT NULL DEFAULT '',
  `description` mediumtext DEFAULT NULL,
  `coverattachmentid` int(10) unsigned NOT NULL DEFAULT 0,
  `state` enum('public','private','profile') NOT NULL DEFAULT 'public',
  `moderation` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`albumid`),
  KEY `userid` (`userid`,`lastpicturedate`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `albumupdate`;
CREATE TABLE `albumupdate` (
  `albumid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`albumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `announcement`;
CREATE TABLE `announcement` (
  `announcementid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `startdate` int(10) unsigned NOT NULL DEFAULT 0,
  `enddate` int(10) unsigned NOT NULL DEFAULT 0,
  `pagetext` mediumtext NOT NULL,
  `forumid` smallint(6) NOT NULL DEFAULT 0,
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `announcementoptions` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`announcementid`),
  KEY `forumid` (`forumid`),
  KEY `enddate` (`enddate`,`forumid`,`startdate`)
) ENGINE=MyISAM AUTO_INCREMENT=1480 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `announcementread`;
CREATE TABLE `announcementread` (
  `announcementid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`announcementid`,`userid`),
  KEY `userid` (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `apiclient`;
CREATE TABLE `apiclient` (
  `apiclientid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `secret` varchar(32) NOT NULL DEFAULT '',
  `apiaccesstoken` varchar(32) NOT NULL DEFAULT '',
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `clienthash` varchar(32) NOT NULL DEFAULT '',
  `clientname` varchar(250) NOT NULL DEFAULT '',
  `clientversion` varchar(50) NOT NULL DEFAULT '',
  `platformname` varchar(250) NOT NULL DEFAULT '',
  `platformversion` varchar(50) NOT NULL DEFAULT '',
  `uniqueid` varchar(250) NOT NULL DEFAULT '',
  `initialipaddress` varchar(45) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL,
  `lastactivity` int(10) unsigned NOT NULL,
  PRIMARY KEY (`apiclientid`),
  KEY `clienthash` (`clienthash`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `apilog`;
CREATE TABLE `apilog` (
  `apilogid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `apiclientid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `method` varchar(32) NOT NULL DEFAULT '',
  `paramget` mediumtext DEFAULT NULL,
  `parampost` mediumtext DEFAULT NULL,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  PRIMARY KEY (`apilogid`),
  KEY `apiclientid` (`apiclientid`,`method`,`dateline`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `apipost`;
CREATE TABLE `apipost` (
  `apipostid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `contenttypeid` int(10) unsigned NOT NULL DEFAULT 0,
  `contentid` int(10) unsigned NOT NULL DEFAULT 0,
  `clientname` varchar(250) NOT NULL DEFAULT '',
  `clientversion` varchar(50) NOT NULL DEFAULT '',
  `platformname` varchar(250) NOT NULL DEFAULT '',
  `platformversion` varchar(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`apipostid`),
  KEY `contenttypeid` (`contenttypeid`,`contentid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `attachment`;
CREATE TABLE `attachment` (
  `attachmentid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `contenttypeid` int(10) unsigned NOT NULL DEFAULT 0,
  `contentid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `filedataid` int(10) unsigned NOT NULL DEFAULT 0,
  `state` enum('visible','moderation') NOT NULL DEFAULT 'visible',
  `counter` int(10) unsigned NOT NULL DEFAULT 0,
  `posthash` varchar(32) NOT NULL DEFAULT '',
  `filename` varchar(255) NOT NULL DEFAULT '',
  `caption` text DEFAULT NULL,
  `reportthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `settings` mediumtext DEFAULT NULL,
  `displayorder` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`attachmentid`),
  KEY `contentid` (`contentid`),
  KEY `userid` (`userid`,`contenttypeid`),
  KEY `posthash` (`posthash`,`userid`),
  KEY `filedataid` (`filedataid`,`userid`),
  KEY `contenttypeid` (`contenttypeid`,`contentid`,`attachmentid`)
) ENGINE=InnoDB AUTO_INCREMENT=630 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `attachmentcategory`;
CREATE TABLE `attachmentcategory` (
  `categoryid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL DEFAULT '',
  `parentid` int(10) unsigned NOT NULL DEFAULT 0,
  `displayorder` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`categoryid`),
  KEY `userid` (`userid`,`parentid`,`displayorder`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `attachmentcategoryuser`;
CREATE TABLE `attachmentcategoryuser` (
  `filedataid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `categoryid` int(10) unsigned NOT NULL DEFAULT 0,
  `filename` varchar(255) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`filedataid`,`userid`),
  KEY `categoryid` (`categoryid`,`userid`,`filedataid`),
  KEY `userid` (`userid`,`categoryid`,`dateline`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `attachmentpermission`;
CREATE TABLE `attachmentpermission` (
  `attachmentpermissionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `extension` varchar(20) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL DEFAULT '',
  `usergroupid` int(10) unsigned NOT NULL DEFAULT 0,
  `size` int(10) unsigned NOT NULL DEFAULT 0,
  `width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `height` smallint(5) unsigned NOT NULL DEFAULT 0,
  `attachmentpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`attachmentpermissionid`),
  UNIQUE KEY `extension` (`extension`,`usergroupid`),
  KEY `usergroupid` (`usergroupid`)
) ENGINE=MyISAM AUTO_INCREMENT=101 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `attachmenttype`;
CREATE TABLE `attachmenttype` (
  `extension` varchar(20) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL DEFAULT '',
  `mimetype` varchar(255) NOT NULL DEFAULT '',
  `size` int(10) unsigned NOT NULL DEFAULT 0,
  `width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `height` smallint(5) unsigned NOT NULL DEFAULT 0,
  `display` smallint(5) unsigned NOT NULL DEFAULT 0,
  `contenttypes` mediumtext DEFAULT NULL,
  PRIMARY KEY (`extension`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `attachmentviews`;
CREATE TABLE `attachmentviews` (
  `attachmentid` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `postid` (`attachmentid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `autosave`;
CREATE TABLE `autosave` (
  `contenttypeid` varbinary(100) NOT NULL DEFAULT '',
  `parentcontentid` int(10) unsigned NOT NULL DEFAULT 0,
  `contentid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `pagetext` mediumtext DEFAULT NULL,
  `title` mediumtext DEFAULT NULL,
  `posthash` char(32) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`contentid`,`parentcontentid`,`contenttypeid`,`userid`),
  KEY `userid` (`userid`),
  KEY `contenttypeid` (`contenttypeid`,`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `avatar`;
CREATE TABLE `avatar` (
  `avatarid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` char(100) NOT NULL DEFAULT '',
  `minimumposts` int(10) unsigned NOT NULL DEFAULT 0,
  `avatarpath` char(100) NOT NULL DEFAULT '',
  `imagecategoryid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`avatarid`),
  KEY `avatarind` (`minimumposts`,`title`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `bbcode`;
CREATE TABLE `bbcode` (
  `bbcodeid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `bbcodetag` varchar(200) NOT NULL DEFAULT '',
  `bbcodereplacement` mediumtext DEFAULT NULL,
  `bbcodeexample` varchar(200) NOT NULL DEFAULT '',
  `bbcodeexplanation` mediumtext NOT NULL,
  `twoparams` smallint(6) NOT NULL DEFAULT 0,
  `title` varchar(100) NOT NULL DEFAULT '',
  `buttonimage` varchar(250) NOT NULL DEFAULT '',
  `options` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`bbcodeid`),
  UNIQUE KEY `uniquetag` (`bbcodetag`,`twoparams`)
) ENGINE=MyISAM AUTO_INCREMENT=34 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `bbcode_video`;
CREATE TABLE `bbcode_video` (
  `providerid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tagoption` varchar(50) NOT NULL DEFAULT '',
  `provider` varchar(50) NOT NULL DEFAULT '',
  `url` varchar(100) NOT NULL DEFAULT '',
  `regex_url` varchar(254) NOT NULL DEFAULT '',
  `regex_scrape` varchar(254) NOT NULL DEFAULT '',
  `embed` mediumtext DEFAULT NULL,
  `priority` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`providerid`),
  UNIQUE KEY `tagoption` (`tagoption`),
  KEY `priority` (`priority`),
  KEY `provider` (`provider`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `block`;
CREATE TABLE `block` (
  `blockid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `blocktypeid` int(11) NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL DEFAULT '',
  `description` mediumtext DEFAULT NULL,
  `url` varchar(100) NOT NULL DEFAULT '',
  `cachettl` int(11) NOT NULL DEFAULT 0,
  `displayorder` smallint(6) NOT NULL DEFAULT 0,
  `active` smallint(6) NOT NULL DEFAULT 0,
  `configcache` mediumblob DEFAULT NULL,
  `product` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`blockid`),
  KEY `blocktypeid` (`blocktypeid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `blockconfig`;
CREATE TABLE `blockconfig` (
  `blockid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL DEFAULT '',
  `value` mediumtext DEFAULT NULL,
  `serialized` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`blockid`,`name`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `blocktype`;
CREATE TABLE `blocktype` (
  `blocktypeid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `productid` varchar(25) NOT NULL DEFAULT '',
  `name` varchar(50) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL DEFAULT '',
  `description` mediumtext DEFAULT NULL,
  `allowcache` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`blocktypeid`),
  UNIQUE KEY `name` (`name`),
  KEY `productid` (`productid`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `bookmarksite`;
CREATE TABLE `bookmarksite` (
  `bookmarksiteid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `iconpath` varchar(250) NOT NULL DEFAULT '',
  `active` smallint(5) unsigned NOT NULL DEFAULT 0,
  `displayorder` int(10) unsigned NOT NULL DEFAULT 0,
  `url` varchar(250) NOT NULL DEFAULT '',
  `utf8encode` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`bookmarksiteid`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `cacheid` varbinary(64) NOT NULL,
  `expires` int(10) unsigned NOT NULL,
  `created` int(10) unsigned NOT NULL,
  `locktime` int(10) unsigned NOT NULL,
  `serialized` enum('0','1') NOT NULL DEFAULT '0',
  `data` mediumtext DEFAULT NULL,
  PRIMARY KEY (`cacheid`),
  KEY `expires` (`expires`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `cacheevent`;
CREATE TABLE `cacheevent` (
  `cacheid` varbinary(64) NOT NULL,
  `event` varbinary(50) NOT NULL,
  PRIMARY KEY (`cacheid`,`event`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `calendar`;
CREATE TABLE `calendar` (
  `calendarid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `description` varchar(100) NOT NULL DEFAULT '',
  `displayorder` smallint(6) NOT NULL DEFAULT 0,
  `neweventemail` text DEFAULT NULL,
  `moderatenew` smallint(6) NOT NULL DEFAULT 0,
  `startofweek` smallint(6) NOT NULL DEFAULT 0,
  `options` int(10) unsigned NOT NULL DEFAULT 0,
  `cutoff` smallint(5) unsigned NOT NULL DEFAULT 0,
  `eventcount` smallint(5) unsigned NOT NULL DEFAULT 0,
  `birthdaycount` smallint(5) unsigned NOT NULL DEFAULT 0,
  `startyear` smallint(5) unsigned NOT NULL DEFAULT 2000,
  `endyear` smallint(5) unsigned NOT NULL DEFAULT 2006,
  `holidays` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`calendarid`),
  KEY `displayorder` (`displayorder`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `calendarcustomfield`;
CREATE TABLE `calendarcustomfield` (
  `calendarcustomfieldid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `calendarid` int(10) unsigned NOT NULL DEFAULT 0,
  `title` varchar(255) NOT NULL DEFAULT '',
  `options` mediumtext DEFAULT NULL,
  `allowentry` smallint(6) NOT NULL DEFAULT 1,
  `required` smallint(6) NOT NULL DEFAULT 0,
  `length` smallint(5) unsigned NOT NULL DEFAULT 0,
  `description` mediumtext DEFAULT NULL,
  PRIMARY KEY (`calendarcustomfieldid`),
  KEY `calendarid` (`calendarid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `calendarmoderator`;
CREATE TABLE `calendarmoderator` (
  `calendarmoderatorid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `calendarid` int(10) unsigned NOT NULL DEFAULT 0,
  `neweventemail` smallint(6) NOT NULL DEFAULT 0,
  `permissions` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`calendarmoderatorid`),
  KEY `userid` (`userid`,`calendarid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `calendarpermission`;
CREATE TABLE `calendarpermission` (
  `calendarpermissionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `calendarid` int(10) unsigned NOT NULL DEFAULT 0,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `calendarpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`calendarpermissionid`),
  KEY `calendarid` (`calendarid`),
  KEY `usergroupid` (`usergroupid`)
) ENGINE=MyISAM AUTO_INCREMENT=15 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `contentpriority`;
CREATE TABLE `contentpriority` (
  `contenttypeid` varchar(20) NOT NULL,
  `sourceid` int(10) unsigned NOT NULL,
  `prioritylevel` double(2,1) unsigned NOT NULL,
  PRIMARY KEY (`contenttypeid`,`sourceid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `contentread`;
CREATE TABLE `contentread` (
  `readid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `contenttypeid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `contentid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `readtype` enum('read','view','other') NOT NULL DEFAULT 'other',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `ipid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`contenttypeid`,`contentid`,`userid`,`readtype`),
  UNIQUE KEY `readid` (`readid`),
  KEY `utd` (`userid`,`contenttypeid`,`dateline`),
  KEY `tcd` (`contenttypeid`,`contentid`,`dateline`),
  KEY `dateline` (`dateline`)
) ENGINE=InnoDB AUTO_INCREMENT=230 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `contenttype`;
CREATE TABLE `contenttype` (
  `contenttypeid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `class` varbinary(50) NOT NULL,
  `packageid` int(10) unsigned NOT NULL,
  `canplace` enum('0','1') DEFAULT '0',
  `cansearch` enum('0','1') DEFAULT '0',
  `cantag` enum('0','1') DEFAULT '0',
  `canattach` enum('0','1') DEFAULT '0',
  `isaggregator` enum('0','1') NOT NULL DEFAULT '0',
  PRIMARY KEY (`contenttypeid`),
  UNIQUE KEY `packageclass` (`packageid`,`class`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `cpsession`;
CREATE TABLE `cpsession` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `hash` varchar(32) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`hash`)
) ENGINE=MEMORY DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `cron`;
CREATE TABLE `cron` (
  `cronid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nextrun` int(10) unsigned NOT NULL DEFAULT 0,
  `weekday` smallint(6) NOT NULL DEFAULT 0,
  `day` smallint(6) NOT NULL DEFAULT 0,
  `hour` smallint(6) NOT NULL DEFAULT 0,
  `minute` varchar(100) NOT NULL DEFAULT '',
  `filename` varchar(50) NOT NULL DEFAULT '',
  `loglevel` smallint(6) NOT NULL DEFAULT 0,
  `active` smallint(5) unsigned NOT NULL DEFAULT 1,
  `varname` varchar(100) NOT NULL DEFAULT '',
  `volatile` smallint(5) unsigned NOT NULL DEFAULT 0,
  `product` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`cronid`),
  UNIQUE KEY `varname` (`varname`),
  KEY `nextrun` (`nextrun`)
) ENGINE=MyISAM AUTO_INCREMENT=24 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `cronlog`;
CREATE TABLE `cronlog` (
  `cronlogid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `description` mediumtext DEFAULT NULL,
  `type` smallint(5) unsigned NOT NULL DEFAULT 0,
  `varname` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`cronlogid`),
  KEY `varname` (`varname`)
) ENGINE=MyISAM AUTO_INCREMENT=33625 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `customavatar`;
CREATE TABLE `customavatar` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `filedata` mediumblob DEFAULT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `filename` varchar(100) NOT NULL DEFAULT '',
  `visible` smallint(6) NOT NULL DEFAULT 1,
  `filesize` int(10) unsigned NOT NULL DEFAULT 0,
  `width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `height` smallint(5) unsigned NOT NULL DEFAULT 0,
  `filedata_thumb` mediumblob DEFAULT NULL,
  `width_thumb` int(10) unsigned NOT NULL DEFAULT 0,
  `height_thumb` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `customprofile`;
CREATE TABLE `customprofile` (
  `customprofileid` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(100) DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `userid` int(11) NOT NULL,
  `themeid` int(11) DEFAULT NULL,
  `font_family` varchar(255) DEFAULT NULL,
  `fontsize` varchar(20) DEFAULT NULL,
  `title_text_color` varchar(20) DEFAULT NULL,
  `page_background_color` varchar(20) DEFAULT NULL,
  `page_background_image` varchar(255) DEFAULT NULL,
  `page_background_repeat` varchar(20) DEFAULT NULL,
  `module_text_color` varchar(20) DEFAULT NULL,
  `module_link_color` varchar(20) DEFAULT NULL,
  `module_background_color` varchar(20) DEFAULT NULL,
  `module_background_image` varchar(255) DEFAULT NULL,
  `module_background_repeat` varchar(20) DEFAULT NULL,
  `module_border` varchar(20) DEFAULT NULL,
  `content_text_color` varchar(20) DEFAULT NULL,
  `content_link_color` varchar(20) DEFAULT NULL,
  `content_background_color` varchar(20) DEFAULT NULL,
  `content_background_image` varchar(255) DEFAULT NULL,
  `content_background_repeat` varchar(20) DEFAULT NULL,
  `content_border` varchar(20) DEFAULT NULL,
  `button_text_color` varchar(20) DEFAULT NULL,
  `button_background_color` varchar(20) DEFAULT NULL,
  `button_background_image` varchar(255) DEFAULT NULL,
  `button_background_repeat` varchar(20) DEFAULT NULL,
  `button_border` varchar(20) DEFAULT NULL,
  `moduleinactive_text_color` varchar(20) DEFAULT NULL,
  `moduleinactive_link_color` varchar(20) DEFAULT NULL,
  `moduleinactive_background_color` varchar(20) DEFAULT NULL,
  `moduleinactive_background_image` varchar(255) DEFAULT NULL,
  `moduleinactive_background_repeat` varchar(20) DEFAULT NULL,
  `moduleinactive_border` varchar(20) DEFAULT NULL,
  `headers_text_color` varchar(20) DEFAULT NULL,
  `headers_link_color` varchar(20) DEFAULT NULL,
  `headers_background_color` varchar(20) DEFAULT NULL,
  `headers_background_image` varchar(255) DEFAULT NULL,
  `headers_background_repeat` varchar(20) DEFAULT NULL,
  `headers_border` varchar(20) DEFAULT NULL,
  `page_link_color` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`customprofileid`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `customprofilepic`;
CREATE TABLE `customprofilepic` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `filedata` mediumblob DEFAULT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `filename` varchar(100) NOT NULL DEFAULT '',
  `visible` smallint(6) NOT NULL DEFAULT 1,
  `filesize` int(10) unsigned NOT NULL DEFAULT 0,
  `width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `height` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `datastore`;
CREATE TABLE `datastore` (
  `title` varchar(50) NOT NULL DEFAULT '',
  `data` mediumtext DEFAULT NULL,
  `unserialize` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`title`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `dbquery`;
CREATE TABLE `dbquery` (
  `dbqueryid` varchar(32) NOT NULL,
  `querytype` enum('u','d','i','s') NOT NULL,
  `query_string` text DEFAULT NULL,
  PRIMARY KEY (`dbqueryid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `deletionlog`;
CREATE TABLE `deletionlog` (
  `primaryid` int(10) unsigned NOT NULL DEFAULT 0,
  `type` enum('post','thread','visitormessage','groupmessage','picturecomment') NOT NULL DEFAULT 'post',
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `reason` varchar(125) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`primaryid`,`type`),
  KEY `type` (`type`,`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `discussion`;
CREATE TABLE `discussion` (
  `discussionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `groupid` int(10) unsigned NOT NULL,
  `firstpostid` int(10) unsigned NOT NULL,
  `lastpostid` int(10) unsigned NOT NULL,
  `lastpost` int(10) unsigned NOT NULL,
  `lastposter` varchar(255) NOT NULL,
  `lastposterid` int(10) unsigned NOT NULL,
  `visible` int(10) unsigned NOT NULL DEFAULT 0,
  `deleted` int(10) unsigned NOT NULL DEFAULT 0,
  `moderation` int(10) unsigned NOT NULL DEFAULT 0,
  `subscribers` enum('0','1') DEFAULT '0',
  PRIMARY KEY (`discussionid`),
  KEY `groupid` (`groupid`,`lastpost`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `discussionread`;
CREATE TABLE `discussionread` (
  `userid` int(10) unsigned NOT NULL,
  `discussionid` int(10) unsigned NOT NULL,
  `readtime` int(10) unsigned NOT NULL,
  PRIMARY KEY (`userid`,`discussionid`),
  KEY `readtime` (`readtime`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `editlog`;
CREATE TABLE `editlog` (
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `reason` varchar(200) NOT NULL DEFAULT '',
  `hashistory` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`postid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `event`;
CREATE TABLE `event` (
  `eventid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `event` mediumtext NOT NULL,
  `title` varchar(254) NOT NULL DEFAULT '',
  `allowsmilies` smallint(6) NOT NULL DEFAULT 1,
  `calendarid` int(10) unsigned NOT NULL DEFAULT 0,
  `recurring` smallint(6) NOT NULL DEFAULT 0,
  `recuroption` varchar(6) NOT NULL DEFAULT '',
  `dateline_from` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline_to` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` smallint(6) NOT NULL DEFAULT 0,
  `utc` decimal(4,2) NOT NULL DEFAULT 0.00,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `customfields` mediumtext DEFAULT NULL,
  `dst` smallint(5) unsigned NOT NULL DEFAULT 1,
  `title_encoded` smallint(6) NOT NULL DEFAULT 1,
  PRIMARY KEY (`eventid`),
  KEY `userid` (`userid`),
  KEY `daterange` (`dateline_to`,`dateline_from`,`visible`,`calendarid`),
  KEY `calendarid` (`calendarid`),
  KEY `visible` (`visible`)
) ENGINE=MyISAM AUTO_INCREMENT=31 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `externalcache`;
CREATE TABLE `externalcache` (
  `cachehash` varchar(32) NOT NULL DEFAULT '',
  `text` mediumtext DEFAULT NULL,
  `headers` mediumtext DEFAULT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`cachehash`),
  KEY `dateline` (`dateline`,`cachehash`),
  KEY `forumid` (`forumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `faq`;
CREATE TABLE `faq` (
  `faqname` varchar(250) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL DEFAULT '',
  `faqparent` varchar(50) NOT NULL DEFAULT '',
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `volatile` smallint(5) unsigned NOT NULL DEFAULT 0,
  `product` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`faqname`),
  KEY `faqparent` (`faqparent`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `filedata`;
CREATE TABLE `filedata` (
  `filedataid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `filedata` mediumblob DEFAULT NULL,
  `filesize` int(10) unsigned NOT NULL DEFAULT 0,
  `thumbnail` mediumblob DEFAULT NULL,
  `filehash` varchar(32) NOT NULL DEFAULT '',
  `thumbnail_dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `thumbnail_filesize` int(10) unsigned NOT NULL DEFAULT 0,
  `extension` varchar(20) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL DEFAULT '',
  `width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `height` smallint(5) unsigned NOT NULL DEFAULT 0,
  `thumbnail_width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `thumbnail_height` smallint(5) unsigned NOT NULL DEFAULT 0,
  `refcount` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`filedataid`),
  KEY `filesize` (`filesize`),
  KEY `filehash` (`filehash`),
  KEY `userid` (`userid`),
  KEY `refcount` (`refcount`,`dateline`)
) ENGINE=MyISAM AUTO_INCREMENT=3057 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `forum`;
CREATE TABLE `forum` (
  `forumid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `styleid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `title` varchar(100) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `displayorder` smallint(6) NOT NULL DEFAULT 0,
  `replycount` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpost` int(11) NOT NULL DEFAULT 0,
  `lastposter` varchar(100) NOT NULL DEFAULT '',
  `threadcount` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `daysprune` smallint(6) NOT NULL DEFAULT 0,
  `newpostemail` text DEFAULT NULL,
  `newthreademail` text DEFAULT NULL,
  `parentid` smallint(6) NOT NULL DEFAULT 0,
  `parentlist` varchar(250) NOT NULL DEFAULT '',
  `lastthread` varchar(250) NOT NULL DEFAULT '',
  `lastthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `password` varchar(50) NOT NULL DEFAULT '',
  `link` varchar(200) NOT NULL DEFAULT '',
  `lasticonid` smallint(6) NOT NULL DEFAULT 0,
  `options` int(10) unsigned NOT NULL DEFAULT 0,
  `childlist` text DEFAULT NULL,
  `lastpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `title_clean` varchar(100) NOT NULL DEFAULT '',
  `description_clean` text DEFAULT NULL,
  `showprivate` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `defaultsortfield` varchar(50) NOT NULL DEFAULT 'lastpost',
  `defaultsortorder` enum('asc','desc') NOT NULL DEFAULT 'desc',
  `lastprefixid` varchar(25) NOT NULL DEFAULT '',
  `imageprefix` varchar(100) NOT NULL DEFAULT '',
  `lastposterid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`forumid`)
) ENGINE=MyISAM AUTO_INCREMENT=924 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `forumpermission`;
CREATE TABLE `forumpermission` (
  `forumpermissionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `forumpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`forumpermissionid`),
  UNIQUE KEY `ugid_fid` (`usergroupid`,`forumid`)
) ENGINE=MyISAM AUTO_INCREMENT=598 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `forumprefixset`;
CREATE TABLE `forumprefixset` (
  `forumid` int(10) unsigned NOT NULL DEFAULT 0,
  `prefixsetid` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`forumid`,`prefixsetid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `forumread`;
CREATE TABLE `forumread` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `readtime` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`forumid`,`userid`),
  KEY `readtime` (`readtime`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `forumrunner_push_data`;
CREATE TABLE `forumrunner_push_data` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `vb_userid` int(10) unsigned NOT NULL DEFAULT 0,
  `vb_pmid` int(10) unsigned NOT NULL DEFAULT 0,
  `vb_threadid` int(11) NOT NULL DEFAULT 0,
  `vb_threadread` int(11) NOT NULL DEFAULT 0,
  `vb_subsent` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `forumrunner_push_users`;
CREATE TABLE `forumrunner_push_users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `vb_userid` int(10) unsigned NOT NULL,
  `fr_username` varchar(45) NOT NULL,
  `last_login` datetime DEFAULT NULL,
  `b` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `groupmessage`;
CREATE TABLE `groupmessage` (
  `gmid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `postuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `postusername` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `state` enum('visible','moderation','deleted') NOT NULL DEFAULT 'visible',
  `title` varchar(255) NOT NULL DEFAULT '',
  `pagetext` mediumtext DEFAULT NULL,
  `ipaddress` int(10) unsigned NOT NULL DEFAULT 0,
  `allowsmilie` smallint(5) unsigned NOT NULL DEFAULT 0,
  `reportthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `discussionid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`gmid`),
  KEY `discussionid` (`discussionid`,`dateline`,`state`),
  KEY `postuserid` (`postuserid`,`discussionid`,`state`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `groupmessage_hash`;
CREATE TABLE `groupmessage_hash` (
  `postuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `groupid` int(10) unsigned NOT NULL DEFAULT 0,
  `dupehash` varchar(32) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `postuserid` (`postuserid`,`dupehash`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `groupread`;
CREATE TABLE `groupread` (
  `userid` int(10) unsigned NOT NULL,
  `groupid` int(10) unsigned NOT NULL,
  `readtime` int(10) unsigned NOT NULL,
  PRIMARY KEY (`userid`,`groupid`),
  KEY `readtime` (`readtime`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `holiday`;
CREATE TABLE `holiday` (
  `holidayid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `recurring` smallint(5) unsigned NOT NULL DEFAULT 0,
  `recuroption` varchar(6) NOT NULL DEFAULT '',
  `allowsmilies` smallint(6) NOT NULL DEFAULT 1,
  PRIMARY KEY (`holidayid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `humanverify`;
CREATE TABLE `humanverify` (
  `hash` char(32) NOT NULL DEFAULT '',
  `answer` mediumtext DEFAULT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `viewed` smallint(5) unsigned NOT NULL DEFAULT 0,
  KEY `hash` (`hash`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `hvanswer`;
CREATE TABLE `hvanswer` (
  `answerid` int(11) NOT NULL AUTO_INCREMENT,
  `questionid` int(11) NOT NULL DEFAULT 0,
  `answer` varchar(255) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`answerid`),
  KEY `questionid` (`questionid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `hvquestion`;
CREATE TABLE `hvquestion` (
  `questionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `regex` varchar(255) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`questionid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `icon`;
CREATE TABLE `icon` (
  `iconid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` char(100) NOT NULL DEFAULT '',
  `iconpath` char(100) NOT NULL DEFAULT '',
  `imagecategoryid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`iconid`)
) ENGINE=MyISAM AUTO_INCREMENT=15 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `imagecategory`;
CREATE TABLE `imagecategory` (
  `imagecategoryid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `imagetype` smallint(5) unsigned NOT NULL DEFAULT 0,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`imagecategoryid`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `imagecategorypermission`;
CREATE TABLE `imagecategorypermission` (
  `imagecategoryid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  KEY `imagecategoryid` (`imagecategoryid`,`usergroupid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `indexqueue`;
CREATE TABLE `indexqueue` (
  `queueid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `contenttype` varchar(45) NOT NULL,
  `newid` int(10) unsigned NOT NULL,
  `id2` int(10) unsigned NOT NULL,
  `package` varchar(64) NOT NULL,
  `operation` varchar(64) NOT NULL,
  `data` text NOT NULL,
  PRIMARY KEY (`queueid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `infraction`;
CREATE TABLE `infraction` (
  `infractionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `infractionlevelid` int(10) unsigned NOT NULL DEFAULT 0,
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `whoadded` int(10) unsigned NOT NULL DEFAULT 0,
  `points` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `note` varchar(255) NOT NULL DEFAULT '',
  `action` smallint(5) unsigned NOT NULL DEFAULT 0,
  `actiondateline` int(10) unsigned NOT NULL DEFAULT 0,
  `actionuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `actionreason` varchar(255) NOT NULL DEFAULT '',
  `expires` int(10) unsigned NOT NULL DEFAULT 0,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `customreason` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`infractionid`),
  KEY `expires` (`expires`,`action`),
  KEY `userid` (`userid`,`action`),
  KEY `infractonlevelid` (`infractionlevelid`),
  KEY `postid` (`postid`),
  KEY `threadid` (`threadid`)
) ENGINE=MyISAM AUTO_INCREMENT=25903 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `infractionban`;
CREATE TABLE `infractionban` (
  `infractionbanid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usergroupid` int(11) NOT NULL DEFAULT 0,
  `banusergroupid` int(10) unsigned NOT NULL DEFAULT 0,
  `amount` int(10) unsigned NOT NULL DEFAULT 0,
  `period` char(5) NOT NULL DEFAULT '',
  `method` enum('points','infractions') NOT NULL DEFAULT 'infractions',
  PRIMARY KEY (`infractionbanid`),
  KEY `usergroupid` (`usergroupid`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `infractiongroup`;
CREATE TABLE `infractiongroup` (
  `infractiongroupid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usergroupid` int(11) NOT NULL DEFAULT 0,
  `orusergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `pointlevel` int(10) unsigned NOT NULL DEFAULT 0,
  `override` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`infractiongroupid`),
  KEY `usergroupid` (`usergroupid`,`pointlevel`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `infractionlevel`;
CREATE TABLE `infractionlevel` (
  `infractionlevelid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `points` int(10) unsigned NOT NULL DEFAULT 0,
  `expires` int(10) unsigned NOT NULL DEFAULT 0,
  `period` enum('H','D','M','N') NOT NULL DEFAULT 'H',
  `warning` smallint(5) unsigned DEFAULT 0,
  `extend` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`infractionlevelid`)
) ENGINE=MyISAM AUTO_INCREMENT=20 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `ipdata`;
CREATE TABLE `ipdata` (
  `ipid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `contenttypeid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `contentid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `rectype` enum('content','read','view','visit','register','logon','logoff','other') NOT NULL DEFAULT 'other',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `altip` varchar(45) NOT NULL DEFAULT '',
  PRIMARY KEY (`contenttypeid`,`contentid`,`userid`,`rectype`),
  UNIQUE KEY `ipid` (`ipid`),
  KEY `usertype` (`userid`,`contenttypeid`),
  KEY `dateline` (`dateline`)
) ENGINE=InnoDB AUTO_INCREMENT=237 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `language`;
CREATE TABLE `language` (
  `languageid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(50) NOT NULL DEFAULT '',
  `userselect` smallint(5) unsigned NOT NULL DEFAULT 1,
  `options` smallint(5) unsigned NOT NULL DEFAULT 1,
  `languagecode` varchar(12) NOT NULL DEFAULT '',
  `charset` varchar(15) NOT NULL DEFAULT '',
  `imagesoverride` varchar(150) NOT NULL DEFAULT '',
  `dateoverride` varchar(50) NOT NULL DEFAULT '',
  `timeoverride` varchar(50) NOT NULL DEFAULT '',
  `registereddateoverride` varchar(50) NOT NULL DEFAULT '',
  `calformat1override` varchar(50) NOT NULL DEFAULT '',
  `calformat2override` varchar(50) NOT NULL DEFAULT '',
  `logdateoverride` varchar(50) NOT NULL DEFAULT '',
  `decimalsep` char(1) NOT NULL DEFAULT '.',
  `thousandsep` char(1) NOT NULL DEFAULT ',',
  `phrasegroup_global` mediumtext DEFAULT NULL,
  `phrasegroup_cpglobal` mediumtext DEFAULT NULL,
  `phrasegroup_cppermission` mediumtext DEFAULT NULL,
  `phrasegroup_forum` mediumtext DEFAULT NULL,
  `phrasegroup_calendar` mediumtext DEFAULT NULL,
  `phrasegroup_attachment_image` mediumtext DEFAULT NULL,
  `phrasegroup_style` mediumtext DEFAULT NULL,
  `phrasegroup_logging` mediumtext DEFAULT NULL,
  `phrasegroup_cphome` mediumtext DEFAULT NULL,
  `phrasegroup_promotion` mediumtext DEFAULT NULL,
  `phrasegroup_user` mediumtext DEFAULT NULL,
  `phrasegroup_help_faq` mediumtext DEFAULT NULL,
  `phrasegroup_sql` mediumtext DEFAULT NULL,
  `phrasegroup_subscription` mediumtext DEFAULT NULL,
  `phrasegroup_language` mediumtext DEFAULT NULL,
  `phrasegroup_bbcode` mediumtext DEFAULT NULL,
  `phrasegroup_stats` mediumtext DEFAULT NULL,
  `phrasegroup_diagnostic` mediumtext DEFAULT NULL,
  `phrasegroup_maintenance` mediumtext DEFAULT NULL,
  `phrasegroup_profilefield` mediumtext DEFAULT NULL,
  `phrasegroup_thread` mediumtext DEFAULT NULL,
  `phrasegroup_timezone` mediumtext DEFAULT NULL,
  `phrasegroup_banning` mediumtext DEFAULT NULL,
  `phrasegroup_reputation` mediumtext DEFAULT NULL,
  `phrasegroup_wol` mediumtext DEFAULT NULL,
  `phrasegroup_threadmanage` mediumtext DEFAULT NULL,
  `phrasegroup_pm` mediumtext DEFAULT NULL,
  `phrasegroup_cpuser` mediumtext DEFAULT NULL,
  `phrasegroup_accessmask` mediumtext DEFAULT NULL,
  `phrasegroup_cron` mediumtext DEFAULT NULL,
  `phrasegroup_moderator` mediumtext DEFAULT NULL,
  `phrasegroup_cpoption` mediumtext DEFAULT NULL,
  `phrasegroup_cprank` mediumtext DEFAULT NULL,
  `phrasegroup_cpusergroup` mediumtext DEFAULT NULL,
  `phrasegroup_holiday` mediumtext DEFAULT NULL,
  `phrasegroup_posting` mediumtext DEFAULT NULL,
  `phrasegroup_poll` mediumtext DEFAULT NULL,
  `phrasegroup_fronthelp` mediumtext DEFAULT NULL,
  `phrasegroup_register` mediumtext DEFAULT NULL,
  `phrasegroup_search` mediumtext DEFAULT NULL,
  `phrasegroup_showthread` mediumtext DEFAULT NULL,
  `phrasegroup_postbit` mediumtext DEFAULT NULL,
  `phrasegroup_forumdisplay` mediumtext DEFAULT NULL,
  `phrasegroup_messaging` mediumtext DEFAULT NULL,
  `locale` varchar(20) NOT NULL DEFAULT '',
  `phrasegroup_inlinemod` mediumtext DEFAULT NULL,
  `phrasegroup_plugins` mediumtext DEFAULT NULL,
  `phrasegroup_cprofilefield` mediumtext DEFAULT NULL,
  `phrasegroup_reputationlevel` mediumtext DEFAULT NULL,
  `phrasegroup_infraction` mediumtext DEFAULT NULL,
  `phrasegroup_infractionlevel` mediumtext DEFAULT NULL,
  `phrasegroup_prefix` mediumtext DEFAULT NULL,
  `phrasegroup_socialgroups` mediumtext DEFAULT NULL,
  `phrasegroup_prefixadmin` mediumtext DEFAULT NULL,
  `phrasegroup_notice` mediumtext DEFAULT NULL,
  `phrasegroup_album` mediumtext DEFAULT NULL,
  `phrasegroupinfo` mediumtext DEFAULT NULL,
  `phrasegroup_tagscategories` mediumtext DEFAULT NULL,
  `phrasegroup_contenttypes` mediumtext DEFAULT NULL,
  `phrasegroup_advertising` mediumtext NOT NULL,
  `phrasegroup_vbblock` mediumtext DEFAULT NULL,
  `phrasegroup_vbblocksettings` mediumtext DEFAULT NULL,
  `phrasegroup_ckeditor` mediumtext DEFAULT NULL,
  `phrasegroup_activitystream` mediumtext DEFAULT NULL,
  PRIMARY KEY (`languageid`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `mailqueue`;
CREATE TABLE `mailqueue` (
  `mailqueueid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `toemail` mediumtext DEFAULT NULL,
  `subject` mediumtext DEFAULT NULL,
  `message` mediumtext DEFAULT NULL,
  `header` mediumtext DEFAULT NULL,
  `fromemail` mediumtext DEFAULT NULL,
  PRIMARY KEY (`mailqueueid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `moderation`;
CREATE TABLE `moderation` (
  `primaryid` int(10) unsigned NOT NULL DEFAULT 0,
  `type` enum('thread','reply','visitormessage','groupmessage','picturecomment') NOT NULL DEFAULT 'thread',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`primaryid`,`type`),
  KEY `type` (`type`,`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `moderator`;
CREATE TABLE `moderator` (
  `moderatorid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(6) NOT NULL DEFAULT 0,
  `permissions` int(10) unsigned NOT NULL DEFAULT 0,
  `permissions2` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`moderatorid`),
  UNIQUE KEY `userid_forumid` (`userid`,`forumid`)
) ENGINE=MyISAM AUTO_INCREMENT=739 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `moderatorlog`;
CREATE TABLE `moderatorlog` (
  `moderatorlogid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `pollid` int(10) unsigned NOT NULL DEFAULT 0,
  `action` varchar(250) NOT NULL DEFAULT '',
  `type` smallint(5) unsigned NOT NULL DEFAULT 0,
  `threadtitle` varchar(250) NOT NULL DEFAULT '',
  `attachmentid` int(10) unsigned NOT NULL DEFAULT 0,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  `id1` int(10) unsigned NOT NULL DEFAULT 0,
  `id2` int(10) unsigned NOT NULL DEFAULT 0,
  `id3` int(10) unsigned NOT NULL DEFAULT 0,
  `id4` int(10) unsigned NOT NULL DEFAULT 0,
  `id5` int(10) unsigned NOT NULL DEFAULT 0,
  `product` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`moderatorlogid`),
  KEY `threadid` (`threadid`),
  KEY `product` (`product`),
  KEY `id1` (`id1`),
  KEY `id2` (`id2`)
) ENGINE=MyISAM AUTO_INCREMENT=881937 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `navigation`;
CREATE TABLE `navigation` (
  `navid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL DEFAULT '',
  `navtype` enum('tab','menu','link') NOT NULL DEFAULT 'tab',
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `parent` varchar(20) NOT NULL DEFAULT '',
  `url` varchar(255) NOT NULL DEFAULT '',
  `state` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `scripts` varchar(30) DEFAULT '',
  `showperm` varchar(30) DEFAULT '',
  `productid` varchar(25) NOT NULL DEFAULT '',
  `username` varchar(100) NOT NULL DEFAULT '',
  `version` varchar(30) NOT NULL DEFAULT '',
  `dateline` int(11) NOT NULL DEFAULT 0,
  `menuid` varchar(20) NOT NULL DEFAULT '',
  PRIMARY KEY (`navid`),
  UNIQUE KEY `identity` (`name`,`productid`),
  KEY `productid` (`productid`,`state`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `notice`;
CREATE TABLE `notice` (
  `noticeid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `displayorder` int(10) unsigned NOT NULL DEFAULT 0,
  `persistent` smallint(5) unsigned NOT NULL DEFAULT 0,
  `active` smallint(5) unsigned NOT NULL DEFAULT 0,
  `dismissible` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`noticeid`),
  KEY `active` (`active`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `noticecriteria`;
CREATE TABLE `noticecriteria` (
  `noticeid` int(10) unsigned NOT NULL DEFAULT 0,
  `criteriaid` varchar(250) NOT NULL DEFAULT '',
  `condition1` varchar(250) NOT NULL DEFAULT '',
  `condition2` varchar(250) NOT NULL DEFAULT '',
  `condition3` varchar(250) NOT NULL DEFAULT '',
  PRIMARY KEY (`noticeid`,`criteriaid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `noticedismissed`;
CREATE TABLE `noticedismissed` (
  `noticeid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`noticeid`,`userid`),
  KEY `userid` (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `package`;
CREATE TABLE `package` (
  `packageid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `productid` varchar(25) NOT NULL,
  `class` varbinary(50) NOT NULL,
  PRIMARY KEY (`packageid`),
  UNIQUE KEY `class` (`class`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `passwordhistory`;
CREATE TABLE `passwordhistory` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `password` varchar(50) NOT NULL DEFAULT '',
  `passworddate` date NOT NULL DEFAULT '1000-01-01',
  KEY `userid` (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `paymentapi`;
CREATE TABLE `paymentapi` (
  `paymentapiid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `currency` varchar(250) NOT NULL DEFAULT '',
  `recurring` smallint(6) NOT NULL DEFAULT 0,
  `classname` varchar(250) NOT NULL DEFAULT '',
  `active` smallint(6) NOT NULL DEFAULT 0,
  `settings` mediumtext DEFAULT NULL,
  PRIMARY KEY (`paymentapiid`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `paymentinfo`;
CREATE TABLE `paymentinfo` (
  `paymentinfoid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `hash` varchar(32) NOT NULL DEFAULT '',
  `subscriptionid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `subscriptionsubid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `completed` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`paymentinfoid`),
  KEY `hash` (`hash`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `paymenttransaction`;
CREATE TABLE `paymenttransaction` (
  `paymenttransactionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paymentinfoid` int(10) unsigned NOT NULL DEFAULT 0,
  `transactionid` varchar(250) NOT NULL DEFAULT '',
  `state` smallint(5) unsigned NOT NULL DEFAULT 0,
  `amount` double unsigned NOT NULL DEFAULT 0,
  `currency` varchar(5) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `paymentapiid` int(10) unsigned NOT NULL DEFAULT 0,
  `request` mediumtext DEFAULT NULL,
  `reversed` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`paymenttransactionid`),
  KEY `dateline` (`dateline`),
  KEY `transactionid` (`transactionid`),
  KEY `paymentapiid` (`paymentapiid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `phrase`;
CREATE TABLE `phrase` (
  `phraseid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `languageid` smallint(6) NOT NULL DEFAULT 0,
  `varname` varchar(250) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL DEFAULT '',
  `text` mediumtext DEFAULT NULL,
  `product` varchar(25) NOT NULL DEFAULT '',
  `fieldname` varchar(20) NOT NULL DEFAULT '',
  `username` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `version` varchar(30) NOT NULL DEFAULT '',
  PRIMARY KEY (`phraseid`),
  UNIQUE KEY `name_lang_type` (`varname`,`languageid`,`fieldname`),
  KEY `languageid` (`languageid`,`fieldname`,`dateline`)
) ENGINE=MyISAM AUTO_INCREMENT=62002 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `phrasetype`;
CREATE TABLE `phrasetype` (
  `fieldname` varchar(20) NOT NULL DEFAULT '',
  `title` varchar(50) NOT NULL DEFAULT '',
  `editrows` smallint(5) unsigned NOT NULL DEFAULT 0,
  `product` varchar(25) NOT NULL DEFAULT '',
  `special` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`fieldname`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `picturecomment`;
CREATE TABLE `picturecomment` (
  `commentid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `postuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `postusername` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `state` enum('visible','moderation','deleted') NOT NULL DEFAULT 'visible',
  `title` varchar(255) NOT NULL DEFAULT '',
  `pagetext` mediumtext DEFAULT NULL,
  `ipaddress` int(10) unsigned NOT NULL DEFAULT 0,
  `allowsmilie` smallint(6) NOT NULL DEFAULT 1,
  `reportthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `messageread` smallint(5) unsigned NOT NULL DEFAULT 0,
  `filedataid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `sourcecontenttypeid` int(10) unsigned NOT NULL DEFAULT 0,
  `sourcecontentid` int(10) unsigned NOT NULL DEFAULT 0,
  `sourceattachmentid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`commentid`),
  KEY `filedataid` (`filedataid`,`userid`,`dateline`,`state`),
  KEY `postuserid` (`postuserid`,`filedataid`,`userid`,`state`),
  KEY `userid` (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `picturecomment_hash`;
CREATE TABLE `picturecomment_hash` (
  `postuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `filedataid` int(10) unsigned NOT NULL DEFAULT 0,
  `dupehash` varchar(32) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `postuserid` (`postuserid`,`dupehash`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `picturelegacy`;
CREATE TABLE `picturelegacy` (
  `type` enum('album','group') NOT NULL DEFAULT 'album',
  `primaryid` int(10) unsigned NOT NULL DEFAULT 0,
  `pictureid` int(10) unsigned NOT NULL DEFAULT 0,
  `attachmentid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`type`,`primaryid`,`pictureid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `plugin`;
CREATE TABLE `plugin` (
  `pluginid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `hookname` varchar(250) NOT NULL DEFAULT '',
  `phpcode` text DEFAULT NULL,
  `product` varchar(25) NOT NULL DEFAULT '',
  `devkey` varchar(25) NOT NULL DEFAULT '',
  `active` smallint(6) NOT NULL DEFAULT 0,
  `executionorder` smallint(6) NOT NULL DEFAULT 5,
  PRIMARY KEY (`pluginid`),
  KEY `active` (`active`)
) ENGINE=MyISAM AUTO_INCREMENT=135 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `pm`;
CREATE TABLE `pm` (
  `pmid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pmtextid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `folderid` smallint(6) NOT NULL DEFAULT 0,
  `messageread` smallint(5) unsigned NOT NULL DEFAULT 0,
  `parentpmid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`pmid`),
  KEY `pmtextid` (`pmtextid`),
  KEY `userid` (`userid`,`folderid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `pmreceipt`;
CREATE TABLE `pmreceipt` (
  `pmid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `touserid` int(10) unsigned NOT NULL DEFAULT 0,
  `tousername` varchar(100) NOT NULL DEFAULT '',
  `title` varchar(250) NOT NULL DEFAULT '',
  `sendtime` int(10) unsigned NOT NULL DEFAULT 0,
  `readtime` int(10) unsigned NOT NULL DEFAULT 0,
  `denied` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`pmid`),
  KEY `touserid` (`touserid`),
  KEY `userid` (`userid`,`readtime`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `pmtext`;
CREATE TABLE `pmtext` (
  `pmtextid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `fromuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `fromusername` varchar(100) NOT NULL DEFAULT '',
  `title` varchar(250) NOT NULL DEFAULT '',
  `message` mediumtext DEFAULT NULL,
  `touserarray` mediumtext DEFAULT NULL,
  `iconid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `showsignature` smallint(5) unsigned NOT NULL DEFAULT 0,
  `allowsmilie` smallint(6) NOT NULL DEFAULT 1,
  `reportthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`pmtextid`),
  KEY `fromuserid` (`fromuserid`,`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `pmthrottle`;
CREATE TABLE `pmthrottle` (
  `userid` int(10) unsigned NOT NULL,
  `dateline` int(10) unsigned NOT NULL,
  KEY `userid` (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `podcast`;
CREATE TABLE `podcast` (
  `forumid` int(10) unsigned NOT NULL DEFAULT 0,
  `author` varchar(255) NOT NULL DEFAULT '',
  `category` varchar(255) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '',
  `explicit` smallint(6) NOT NULL DEFAULT 0,
  `enabled` smallint(6) NOT NULL DEFAULT 1,
  `keywords` varchar(255) NOT NULL DEFAULT '',
  `owneremail` varchar(255) NOT NULL DEFAULT '',
  `ownername` varchar(255) NOT NULL DEFAULT '',
  `subtitle` varchar(255) NOT NULL DEFAULT '',
  `summary` mediumtext DEFAULT NULL,
  `categoryid` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`forumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `podcastitem`;
CREATE TABLE `podcastitem` (
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `url` varchar(255) NOT NULL DEFAULT '',
  `length` int(10) unsigned NOT NULL DEFAULT 0,
  `explicit` smallint(5) unsigned NOT NULL DEFAULT 0,
  `keywords` varchar(255) NOT NULL DEFAULT '',
  `subtitle` varchar(255) NOT NULL DEFAULT '',
  `author` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`postid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `podcasturl`;
CREATE TABLE `podcasturl` (
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `url` varchar(255) NOT NULL DEFAULT '',
  `length` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`postid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `poll`;
CREATE TABLE `poll` (
  `pollid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `options` text NOT NULL,
  `votes` text NOT NULL,
  `active` smallint(6) NOT NULL DEFAULT 1,
  `numberoptions` smallint(5) unsigned NOT NULL DEFAULT 0,
  `timeout` smallint(5) unsigned NOT NULL DEFAULT 0,
  `multiple` smallint(5) unsigned NOT NULL DEFAULT 0,
  `voters` smallint(5) unsigned NOT NULL DEFAULT 0,
  `public` smallint(6) NOT NULL DEFAULT 0,
  `lastvote` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`pollid`)
) ENGINE=MyISAM AUTO_INCREMENT=669 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `pollvote`;
CREATE TABLE `pollvote` (
  `pollvoteid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pollid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned DEFAULT NULL,
  `votedate` int(10) unsigned NOT NULL DEFAULT 0,
  `voteoption` int(10) unsigned NOT NULL DEFAULT 0,
  `votetype` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`pollvoteid`),
  UNIQUE KEY `pollid` (`pollid`,`userid`,`votetype`),
  KEY `userid` (`userid`)
) ENGINE=MyISAM AUTO_INCREMENT=36395 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `post`;
CREATE TABLE `post` (
  `postid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `title` varchar(250) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `pagetext` mediumtext NOT NULL,
  `allowsmilie` smallint(6) NOT NULL DEFAULT 0,
  `showsignature` smallint(6) NOT NULL DEFAULT 0,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  `iconid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `visible` smallint(6) NOT NULL DEFAULT 0,
  `parentid` int(10) unsigned NOT NULL DEFAULT 0,
  `attach` smallint(5) unsigned NOT NULL DEFAULT 0,
  `infraction` smallint(5) unsigned NOT NULL DEFAULT 0,
  `reportthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `htmlstate` enum('off','on','on_nl2br') NOT NULL DEFAULT 'on_nl2br',
  PRIMARY KEY (`postid`),
  KEY `threadid` (`threadid`,`userid`),
  KEY `ipaddress` (`ipaddress`),
  KEY `threadid_visible_dateline` (`threadid`,`visible`,`dateline`,`userid`,`postid`),
  KEY `dateline` (`dateline`),
  KEY `userid` (`userid`,`parentid`),
  KEY `user_date` (`userid`,`dateline`)
) ENGINE=MyISAM AUTO_INCREMENT=15326355 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `postedithistory`;
CREATE TABLE `postedithistory` (
  `postedithistoryid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `title` varchar(250) NOT NULL DEFAULT '',
  `iconid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `reason` varchar(200) NOT NULL DEFAULT '',
  `original` smallint(6) NOT NULL DEFAULT 0,
  `pagetext` mediumtext DEFAULT NULL,
  PRIMARY KEY (`postedithistoryid`),
  KEY `postid` (`postid`,`userid`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `posthash`;
CREATE TABLE `posthash` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `dupehash` char(32) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `userid` (`userid`,`dupehash`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `postindex`;
CREATE TABLE `postindex` (
  `wordid` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `intitle` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `score` tinyint(3) unsigned NOT NULL DEFAULT 0,
  UNIQUE KEY `wordid` (`wordid`,`postid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `postlog`;
CREATE TABLE `postlog` (
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `useragent` varchar(255) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  PRIMARY KEY (`postid`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `postparsed`;
CREATE TABLE `postparsed` (
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `hasimages` smallint(6) NOT NULL DEFAULT 0,
  `pagetext_html` mediumtext DEFAULT NULL,
  `styleid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `languageid` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`postid`,`styleid`,`languageid`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `prefix`;
CREATE TABLE `prefix` (
  `prefixid` varchar(25) NOT NULL DEFAULT '',
  `prefixsetid` varchar(25) NOT NULL DEFAULT '',
  `displayorder` int(10) unsigned NOT NULL DEFAULT 0,
  `options` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`prefixid`),
  KEY `prefixsetid` (`prefixsetid`,`displayorder`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `prefixpermission`;
CREATE TABLE `prefixpermission` (
  `prefixid` varchar(25) NOT NULL,
  `usergroupid` smallint(5) unsigned NOT NULL,
  KEY `prefixsetid` (`prefixid`,`usergroupid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `prefixset`;
CREATE TABLE `prefixset` (
  `prefixsetid` varchar(25) NOT NULL DEFAULT '',
  `displayorder` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`prefixsetid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `product`;
CREATE TABLE `product` (
  `productid` varchar(25) NOT NULL DEFAULT '',
  `title` varchar(50) NOT NULL DEFAULT '',
  `description` varchar(250) NOT NULL DEFAULT '',
  `version` varchar(25) NOT NULL DEFAULT '',
  `active` smallint(5) unsigned NOT NULL DEFAULT 1,
  `url` varchar(250) NOT NULL DEFAULT '',
  `versioncheckurl` varchar(250) NOT NULL DEFAULT '',
  PRIMARY KEY (`productid`),
  KEY `active` (`active`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `productcode`;
CREATE TABLE `productcode` (
  `productcodeid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `productid` varchar(25) NOT NULL DEFAULT '',
  `version` varchar(25) NOT NULL DEFAULT '',
  `installcode` mediumtext DEFAULT NULL,
  `uninstallcode` mediumtext DEFAULT NULL,
  PRIMARY KEY (`productcodeid`),
  KEY `productid` (`productid`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `productdependency`;
CREATE TABLE `productdependency` (
  `productdependencyid` int(11) NOT NULL AUTO_INCREMENT,
  `productid` varchar(25) NOT NULL DEFAULT '',
  `dependencytype` varchar(25) NOT NULL DEFAULT '',
  `parentproductid` varchar(25) NOT NULL DEFAULT '',
  `minversion` varchar(50) NOT NULL DEFAULT '',
  `maxversion` varchar(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`productdependencyid`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `profileblockprivacy`;
CREATE TABLE `profileblockprivacy` (
  `userid` int(10) unsigned NOT NULL,
  `blockid` varchar(255) NOT NULL,
  `requirement` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`blockid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `profilefield`;
CREATE TABLE `profilefield` (
  `profilefieldid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `required` smallint(6) NOT NULL DEFAULT 0,
  `hidden` smallint(6) NOT NULL DEFAULT 0,
  `maxlength` smallint(6) NOT NULL DEFAULT 250,
  `size` smallint(6) NOT NULL DEFAULT 25,
  `displayorder` smallint(6) NOT NULL DEFAULT 0,
  `editable` smallint(6) NOT NULL DEFAULT 1,
  `type` enum('input','select','radio','textarea','checkbox','select_multiple') NOT NULL DEFAULT 'input',
  `data` mediumtext DEFAULT NULL,
  `height` smallint(6) NOT NULL DEFAULT 0,
  `def` smallint(6) NOT NULL DEFAULT 0,
  `optional` smallint(6) NOT NULL DEFAULT 0,
  `searchable` smallint(6) NOT NULL DEFAULT 0,
  `memberlist` smallint(6) NOT NULL DEFAULT 0,
  `regex` varchar(255) NOT NULL DEFAULT '',
  `form` smallint(6) NOT NULL DEFAULT 0,
  `html` smallint(6) NOT NULL DEFAULT 0,
  `perline` smallint(5) unsigned NOT NULL DEFAULT 0,
  `profilefieldcategoryid` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`profilefieldid`),
  KEY `profilefieldcategoryid` (`profilefieldcategoryid`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `profilefieldcategory`;
CREATE TABLE `profilefieldcategory` (
  `profilefieldcategoryid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `location` varchar(25) NOT NULL DEFAULT '',
  `allowprivacy` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`profilefieldcategoryid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `profilevisitor`;
CREATE TABLE `profilevisitor` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `visitorid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` smallint(5) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`visitorid`,`userid`),
  KEY `userid` (`userid`,`visible`,`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `ranks`;
CREATE TABLE `ranks` (
  `rankid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `minposts` int(10) unsigned NOT NULL DEFAULT 0,
  `ranklevel` smallint(5) unsigned NOT NULL DEFAULT 0,
  `rankimg` mediumtext DEFAULT NULL,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `type` smallint(6) NOT NULL DEFAULT 0,
  `stack` smallint(5) unsigned NOT NULL DEFAULT 0,
  `display` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`rankid`),
  KEY `grouprank` (`usergroupid`,`minposts`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `reminder`;
CREATE TABLE `reminder` (
  `reminderid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `title` varchar(50) NOT NULL DEFAULT '',
  `text` mediumtext DEFAULT NULL,
  `duedate` int(10) unsigned NOT NULL DEFAULT 0,
  `adminonly` smallint(5) unsigned NOT NULL DEFAULT 1,
  `completedby` int(10) unsigned NOT NULL DEFAULT 0,
  `completedtime` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`reminderid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `reputation`;
CREATE TABLE `reputation` (
  `postid` int(10) unsigned NOT NULL DEFAULT 1,
  `userid` int(10) unsigned NOT NULL DEFAULT 1,
  `reputation` int(11) NOT NULL DEFAULT 0,
  `whoadded` int(10) unsigned NOT NULL DEFAULT 0,
  `reason` varchar(250) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `reputationid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  PRIMARY KEY (`reputationid`),
  UNIQUE KEY `whoadded_postid` (`whoadded`,`postid`),
  KEY `userid` (`userid`),
  KEY `multi` (`postid`,`userid`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM AUTO_INCREMENT=229584 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `reputationlevel`;
CREATE TABLE `reputationlevel` (
  `reputationlevelid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `minimumreputation` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`reputationlevelid`),
  KEY `reputationlevel` (`minimumreputation`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `route`;
CREATE TABLE `route` (
  `routeid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userrequest` varchar(50) NOT NULL,
  `packageid` int(10) unsigned NOT NULL,
  `class` varbinary(50) NOT NULL,
  PRIMARY KEY (`routeid`),
  UNIQUE KEY `userrequest` (`userrequest`),
  UNIQUE KEY `packageid` (`packageid`,`class`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `rssfeed`;
CREATE TABLE `rssfeed` (
  `rssfeedid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `url` text DEFAULT NULL,
  `port` smallint(5) unsigned NOT NULL DEFAULT 80,
  `ttl` smallint(5) unsigned NOT NULL DEFAULT 1500,
  `maxresults` smallint(6) NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `iconid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `titletemplate` mediumtext NOT NULL,
  `bodytemplate` mediumtext NOT NULL,
  `searchwords` mediumtext NOT NULL,
  `itemtype` enum('thread','announcement') NOT NULL DEFAULT 'thread',
  `threadactiondelay` smallint(5) unsigned NOT NULL DEFAULT 0,
  `endannouncement` int(10) unsigned NOT NULL DEFAULT 0,
  `options` int(10) unsigned NOT NULL DEFAULT 0,
  `lastrun` int(10) unsigned NOT NULL DEFAULT 0,
  `prefixid` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`rssfeedid`),
  KEY `lastrun` (`lastrun`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `rsslog`;
CREATE TABLE `rsslog` (
  `rssfeedid` int(10) unsigned NOT NULL DEFAULT 0,
  `itemid` int(10) unsigned NOT NULL DEFAULT 0,
  `itemtype` enum('thread','announcement') NOT NULL DEFAULT 'thread',
  `uniquehash` char(32) NOT NULL DEFAULT '',
  `contenthash` char(32) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `threadactiontime` int(10) unsigned NOT NULL DEFAULT 0,
  `threadactioncomplete` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`rssfeedid`,`itemid`,`itemtype`),
  UNIQUE KEY `uniquehash` (`uniquehash`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `searchcore`;
CREATE TABLE `searchcore` (
  `searchcoreid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `contenttypeid` int(10) unsigned NOT NULL,
  `primaryid` int(10) unsigned NOT NULL,
  `groupcontenttypeid` int(10) unsigned NOT NULL,
  `groupid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  `searchgroupid` int(10) unsigned NOT NULL,
  PRIMARY KEY (`searchcoreid`),
  UNIQUE KEY `contentunique` (`contenttypeid`,`primaryid`),
  KEY `groupid` (`groupcontenttypeid`,`groupid`),
  KEY `dateline` (`dateline`),
  KEY `userid` (`userid`),
  KEY `searchgroupid` (`searchgroupid`),
  KEY `ipaddress` (`ipaddress`)
) ENGINE=InnoDB AUTO_INCREMENT=5341525 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `searchcore_text`;
CREATE TABLE `searchcore_text` (
  `searchcoreid` int(10) unsigned NOT NULL,
  `keywordtext` mediumtext DEFAULT NULL,
  `title` varchar(254) NOT NULL DEFAULT '',
  PRIMARY KEY (`searchcoreid`),
  FULLTEXT KEY `text` (`title`,`keywordtext`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `searchgroup`;
CREATE TABLE `searchgroup` (
  `searchgroupid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `contenttypeid` int(10) unsigned NOT NULL,
  `groupid` int(10) unsigned NOT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL,
  PRIMARY KEY (`searchgroupid`),
  UNIQUE KEY `groupunique` (`contenttypeid`,`groupid`),
  KEY `dateline` (`dateline`),
  KEY `userid` (`userid`)
) ENGINE=InnoDB AUTO_INCREMENT=6252548 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `searchgroup_text`;
CREATE TABLE `searchgroup_text` (
  `searchgroupid` int(10) unsigned NOT NULL,
  `title` varchar(254) NOT NULL DEFAULT '',
  PRIMARY KEY (`searchgroupid`),
  FULLTEXT KEY `grouptitle` (`title`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `searchlog`;
CREATE TABLE `searchlog` (
  `searchlogid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  `searchhash` varchar(32) NOT NULL,
  `sortby` varchar(15) NOT NULL DEFAULT '',
  `sortorder` enum('asc','desc') NOT NULL DEFAULT 'asc',
  `searchtime` float unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `completed` smallint(5) unsigned NOT NULL DEFAULT 0,
  `criteria` mediumtext NOT NULL,
  `results` mediumblob DEFAULT NULL,
  PRIMARY KEY (`searchlogid`),
  KEY `search` (`userid`,`searchhash`,`sortby`,`sortorder`),
  KEY `userfloodcheck` (`userid`,`dateline`),
  KEY `ipfloodcheck` (`ipaddress`,`dateline`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `session`;
CREATE TABLE `session` (
  `sessionhash` varchar(32) NOT NULL DEFAULT '',
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `host` varchar(45) NOT NULL DEFAULT '',
  `useragent` varchar(255) NOT NULL DEFAULT '',
  `lastactivity` int(10) unsigned NOT NULL DEFAULT 0,
  `location` varchar(255) NOT NULL DEFAULT '',
  `styleid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `althash` varchar(32) NOT NULL DEFAULT '',
  `badlocation` smallint(5) unsigned NOT NULL DEFAULT 0,
  `inforum` smallint(5) unsigned NOT NULL DEFAULT 0,
  `inthread` int(10) unsigned NOT NULL DEFAULT 0,
  `incalendar` int(10) unsigned NOT NULL DEFAULT 0,
  `loggedin` smallint(5) unsigned NOT NULL DEFAULT 0,
  `idhash` varchar(32) NOT NULL DEFAULT '',
  `bypass` smallint(6) NOT NULL DEFAULT 0,
  `languageid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `profileupdate` smallint(5) unsigned NOT NULL DEFAULT 0,
  `apiclientid` int(10) unsigned NOT NULL DEFAULT 0,
  `apiaccesstoken` varchar(32) NOT NULL DEFAULT '',
  `isbot` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`sessionhash`),
  KEY `host` (`host`),
  KEY `guest_lookup` (`idhash`,`host`,`userid`),
  KEY `apiaccesstoken` (`apiaccesstoken`),
  KEY `last_activity` (`lastactivity`) USING BTREE,
  KEY `user_activity` (`userid`,`lastactivity`) USING BTREE
) ENGINE=MEMORY DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `setting`;
CREATE TABLE `setting` (
  `varname` varchar(100) NOT NULL DEFAULT '',
  `value` mediumtext NOT NULL,
  `optioncode` mediumtext NOT NULL,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `product` varchar(25) NOT NULL DEFAULT '',
  `datatype` enum('free','number','boolean','bitfield','username','integer','posint') NOT NULL DEFAULT 'free',
  `grouptitle` varchar(50) NOT NULL DEFAULT '',
  `defaultvalue` mediumtext DEFAULT NULL,
  `advanced` smallint(5) unsigned NOT NULL DEFAULT 0,
  `volatile` smallint(5) unsigned NOT NULL DEFAULT 0,
  `blacklist` smallint(6) NOT NULL DEFAULT 0,
  `validationcode` text DEFAULT NULL,
  PRIMARY KEY (`varname`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `settinggroup`;
CREATE TABLE `settinggroup` (
  `grouptitle` varchar(50) NOT NULL DEFAULT '',
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `product` varchar(25) NOT NULL DEFAULT '',
  `volatile` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`grouptitle`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `sigparsed`;
CREATE TABLE `sigparsed` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `styleid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `languageid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `signatureparsed` mediumtext DEFAULT NULL,
  `hasimages` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`styleid`,`languageid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `sigpic`;
CREATE TABLE `sigpic` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `filedata` mediumblob DEFAULT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `filename` varchar(100) NOT NULL DEFAULT '',
  `visible` smallint(6) NOT NULL DEFAULT 1,
  `filesize` int(10) unsigned NOT NULL DEFAULT 0,
  `width` smallint(5) unsigned NOT NULL DEFAULT 0,
  `height` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `skimlinks`;
CREATE TABLE `skimlinks` (
  `userid` int(10) unsigned NOT NULL,
  `enabled` tinyint(3) unsigned NOT NULL,
  PRIMARY KEY (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `smilie`;
CREATE TABLE `smilie` (
  `smilieid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` char(100) NOT NULL DEFAULT '',
  `smilietext` char(20) NOT NULL DEFAULT '',
  `smiliepath` char(100) NOT NULL DEFAULT '',
  `imagecategoryid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`smilieid`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `socialgroup`;
CREATE TABLE `socialgroup` (
  `groupid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `creatoruserid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `members` int(10) unsigned NOT NULL DEFAULT 0,
  `picturecount` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `lastposter` varchar(255) NOT NULL DEFAULT '',
  `lastposterid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastgmid` int(10) unsigned NOT NULL DEFAULT 0,
  `visible` int(10) unsigned NOT NULL DEFAULT 0,
  `deleted` int(10) unsigned NOT NULL DEFAULT 0,
  `moderation` int(10) unsigned NOT NULL DEFAULT 0,
  `type` enum('public','moderated','inviteonly') NOT NULL DEFAULT 'public',
  `moderatedmembers` int(10) unsigned NOT NULL DEFAULT 0,
  `options` int(10) unsigned NOT NULL DEFAULT 0,
  `lastdiscussionid` int(10) unsigned NOT NULL DEFAULT 0,
  `discussions` int(10) unsigned NOT NULL DEFAULT 0,
  `lastdiscussion` varchar(255) NOT NULL DEFAULT '',
  `lastupdate` int(10) unsigned NOT NULL DEFAULT 0,
  `transferowner` int(10) unsigned NOT NULL DEFAULT 0,
  `socialgroupcategoryid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`groupid`),
  KEY `creatoruserid` (`creatoruserid`),
  KEY `dateline` (`dateline`),
  KEY `visible` (`visible`),
  KEY `picturecount` (`picturecount`),
  KEY `members` (`members`),
  KEY `lastpost` (`lastpost`),
  KEY `socialgroupcategoryid` (`socialgroupcategoryid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `socialgroupcategory`;
CREATE TABLE `socialgroupcategory` (
  `socialgroupcategoryid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `creatoruserid` int(10) unsigned NOT NULL,
  `title` varchar(250) NOT NULL,
  `description` text NOT NULL,
  `displayorder` int(10) unsigned NOT NULL,
  `lastupdate` int(10) unsigned NOT NULL,
  `groups` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`socialgroupcategoryid`),
  KEY `displayorder` (`displayorder`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `socialgroupicon`;
CREATE TABLE `socialgroupicon` (
  `groupid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned DEFAULT 0,
  `filedata` mediumblob DEFAULT NULL,
  `extension` varchar(20) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `width` int(10) unsigned NOT NULL DEFAULT 0,
  `height` int(10) unsigned NOT NULL DEFAULT 0,
  `thumbnail_filedata` mediumblob DEFAULT NULL,
  `thumbnail_width` int(10) unsigned NOT NULL DEFAULT 0,
  `thumbnail_height` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`groupid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `socialgroupmember`;
CREATE TABLE `socialgroupmember` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `groupid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `type` enum('member','moderated','invited') NOT NULL DEFAULT 'member',
  PRIMARY KEY (`groupid`,`userid`),
  KEY `groupid` (`groupid`,`type`),
  KEY `userid` (`userid`,`type`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `spamlog`;
CREATE TABLE `spamlog` (
  `postid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`postid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `stats`;
CREATE TABLE `stats` (
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `nuser` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `nthread` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `npost` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `ausers` mediumint(8) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `steam2002_author`;
CREATE TABLE `steam2002_author` (
  `username` varchar(100) NOT NULL,
  `posts` int(10) unsigned NOT NULL DEFAULT 0,
  `donor` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`username`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `steam2002_moderator`;
CREATE TABLE `steam2002_moderator` (
  `forumid` smallint(5) unsigned NOT NULL,
  `displayorder` smallint(5) unsigned NOT NULL,
  `username` varchar(100) NOT NULL,
  PRIMARY KEY (`forumid`,`displayorder`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `steamera_forum`;
CREATE TABLE `steamera_forum` (
  `forumid` smallint(5) unsigned NOT NULL,
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `lastposter` varchar(100) NOT NULL DEFAULT '',
  `lastposterid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `threadcount` int(11) NOT NULL DEFAULT 0,
  `replycount` int(11) NOT NULL DEFAULT 0,
  `lastthread` varchar(250) NOT NULL DEFAULT '',
  `lastthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `lasticonid` smallint(6) NOT NULL DEFAULT 0,
  `lastprefixid` varchar(25) NOT NULL DEFAULT '',
  PRIMARY KEY (`forumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `steamera_opened`;
CREATE TABLE `steamera_opened` (
  `forumid` smallint(5) unsigned NOT NULL,
  `created` int(10) unsigned NOT NULL,
  PRIMARY KEY (`forumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `steamera_state`;
CREATE TABLE `steamera_state` (
  `id` tinyint(4) NOT NULL,
  `cutoff` int(11) NOT NULL DEFAULT 0,
  `members` int(10) unsigned NOT NULL DEFAULT 0,
  `newuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `newusername` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `steamera_thread`;
CREATE TABLE `steamera_thread` (
  `threadid` int(10) unsigned NOT NULL,
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `lastposter` varchar(100) NOT NULL DEFAULT '',
  `lastposterid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `replycount` int(11) NOT NULL DEFAULT 0,
  `eralastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `eralastpostid` int(10) unsigned DEFAULT NULL,
  `eralastuserid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`threadid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `strikes`;
CREATE TABLE `strikes` (
  `striketime` int(10) unsigned NOT NULL DEFAULT 0,
  `strikeip` varchar(45) NOT NULL DEFAULT '',
  `username` varchar(100) NOT NULL DEFAULT '',
  KEY `striketime` (`striketime`),
  KEY `strikeip` (`strikeip`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `style`;
CREATE TABLE `style` (
  `styleid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `parentid` smallint(6) NOT NULL DEFAULT 0,
  `parentlist` varchar(250) NOT NULL DEFAULT '',
  `templatelist` mediumtext DEFAULT NULL,
  `css` mediumtext DEFAULT NULL,
  `stylevars` mediumtext DEFAULT NULL,
  `replacements` mediumtext DEFAULT NULL,
  `userselect` smallint(5) unsigned NOT NULL DEFAULT 1,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `csscolors` mediumtext DEFAULT NULL,
  `editorstyles` mediumtext DEFAULT NULL,
  `type` enum('standard','mobile') NOT NULL DEFAULT 'standard',
  `newstylevars` mediumtext DEFAULT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`styleid`)
) ENGINE=MyISAM AUTO_INCREMENT=45 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `style_orig_2010`;
CREATE TABLE `style_orig_2010` (
  `styleid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `parentid` smallint(6) NOT NULL DEFAULT 0,
  `parentlist` varchar(250) NOT NULL DEFAULT '',
  `templatelist` mediumtext DEFAULT NULL,
  `css` mediumtext DEFAULT NULL,
  `stylevars` mediumtext DEFAULT NULL,
  `replacements` mediumtext DEFAULT NULL,
  `userselect` smallint(5) unsigned NOT NULL DEFAULT 1,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `csscolors` mediumtext DEFAULT NULL,
  `editorstyles` mediumtext DEFAULT NULL,
  PRIMARY KEY (`styleid`)
) ENGINE=MyISAM AUTO_INCREMENT=15 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `style_orig_3612`;
CREATE TABLE `style_orig_3612` (
  `styleid` smallint(5) unsigned NOT NULL,
  `title` varchar(250) NOT NULL DEFAULT '',
  `parentid` smallint(6) NOT NULL DEFAULT 0,
  `parentlist` varchar(250) NOT NULL DEFAULT '',
  `templatelist` mediumtext DEFAULT NULL,
  `css` mediumtext DEFAULT NULL,
  `stylevars` mediumtext DEFAULT NULL,
  `replacements` mediumtext DEFAULT NULL,
  `userselect` smallint(5) unsigned NOT NULL DEFAULT 1,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 0,
  `csscolors` mediumtext DEFAULT NULL,
  `editorstyles` mediumtext DEFAULT NULL,
  PRIMARY KEY (`styleid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
DROP TABLE IF EXISTS `stylevar`;
CREATE TABLE `stylevar` (
  `stylevarid` varchar(250) NOT NULL,
  `styleid` smallint(6) NOT NULL DEFAULT -1,
  `value` mediumblob NOT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  UNIQUE KEY `stylevarinstance` (`stylevarid`,`styleid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `stylevardfn`;
CREATE TABLE `stylevardfn` (
  `stylevarid` varchar(250) NOT NULL,
  `styleid` smallint(6) NOT NULL DEFAULT -1,
  `parentid` smallint(6) NOT NULL,
  `parentlist` varchar(250) NOT NULL DEFAULT '0',
  `stylevargroup` varchar(250) NOT NULL,
  `product` varchar(25) NOT NULL DEFAULT 'vbulletin',
  `datatype` varchar(25) NOT NULL DEFAULT 'string',
  `validation` varchar(250) NOT NULL,
  `failsafe` mediumblob NOT NULL,
  `units` enum('','%','px','pt','em','ex','pc','in','cm','mm') NOT NULL DEFAULT '',
  `uneditable` tinyint(3) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`stylevarid`,`styleid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscribediscussion`;
CREATE TABLE `subscribediscussion` (
  `subscribediscussionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL,
  `discussionid` int(10) unsigned NOT NULL,
  `emailupdate` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`subscribediscussionid`),
  UNIQUE KEY `userdiscussion` (`userid`,`discussionid`),
  KEY `discussionid` (`discussionid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscribeevent`;
CREATE TABLE `subscribeevent` (
  `subscribeeventid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `eventid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastreminder` int(10) unsigned NOT NULL DEFAULT 0,
  `reminder` int(10) unsigned NOT NULL DEFAULT 3600,
  PRIMARY KEY (`subscribeeventid`),
  UNIQUE KEY `subindex` (`userid`,`eventid`),
  KEY `eventid` (`eventid`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscribeforum`;
CREATE TABLE `subscribeforum` (
  `subscribeforumid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `emailupdate` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`subscribeforumid`),
  UNIQUE KEY `subindex` (`userid`,`forumid`),
  KEY `forumid` (`forumid`)
) ENGINE=MyISAM AUTO_INCREMENT=28889 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscribegroup`;
CREATE TABLE `subscribegroup` (
  `subscribegroupid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL,
  `groupid` int(10) unsigned NOT NULL,
  `emailupdate` enum('daily','weekly','none') NOT NULL DEFAULT 'none',
  PRIMARY KEY (`subscribegroupid`),
  UNIQUE KEY `usergroup` (`userid`,`groupid`),
  KEY `groupid` (`groupid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscribethread`;
CREATE TABLE `subscribethread` (
  `subscribethreadid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `emailupdate` smallint(5) unsigned NOT NULL DEFAULT 0,
  `folderid` int(10) unsigned NOT NULL DEFAULT 0,
  `canview` smallint(5) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`subscribethreadid`),
  UNIQUE KEY `threadid` (`threadid`,`userid`),
  KEY `userid` (`userid`,`folderid`)
) ENGINE=MyISAM AUTO_INCREMENT=2251263 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscription`;
CREATE TABLE `subscription` (
  `subscriptionid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `cost` mediumtext DEFAULT NULL,
  `forums` mediumtext DEFAULT NULL,
  `nusergroupid` smallint(6) NOT NULL DEFAULT 0,
  `membergroupids` varchar(255) NOT NULL DEFAULT '',
  `active` smallint(5) unsigned NOT NULL DEFAULT 0,
  `displayorder` smallint(5) unsigned NOT NULL DEFAULT 1,
  `options` int(10) unsigned NOT NULL DEFAULT 0,
  `adminoptions` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`subscriptionid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscriptionlog`;
CREATE TABLE `subscriptionlog` (
  `subscriptionlogid` mediumint(8) unsigned NOT NULL AUTO_INCREMENT,
  `subscriptionid` smallint(6) NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `pusergroupid` smallint(6) NOT NULL DEFAULT 0,
  `status` smallint(6) NOT NULL DEFAULT 0,
  `regdate` int(10) unsigned NOT NULL DEFAULT 0,
  `expirydate` int(10) unsigned DEFAULT 0,
  PRIMARY KEY (`subscriptionlogid`),
  KEY `userid` (`userid`,`subscriptionid`),
  KEY `subscriptionid` (`subscriptionid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `subscriptionpermission`;
CREATE TABLE `subscriptionpermission` (
  `subscriptionpermissionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `subscriptionid` int(10) unsigned NOT NULL DEFAULT 0,
  `usergroupid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`subscriptionpermissionid`),
  UNIQUE KEY `subscriptionid` (`subscriptionid`,`usergroupid`),
  KEY `usergroupid` (`usergroupid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `tachyforumcounter`;
CREATE TABLE `tachyforumcounter` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `threadcount` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `replycount` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`forumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `tachyforumpost`;
CREATE TABLE `tachyforumpost` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `lastposter` varchar(100) NOT NULL DEFAULT '',
  `lastthread` varchar(250) NOT NULL DEFAULT '',
  `lastthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `lasticonid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `lastpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastprefixid` varchar(25) NOT NULL DEFAULT '',
  `lastposterid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`forumid`),
  KEY `forumid` (`forumid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `tachythreadcounter`;
CREATE TABLE `tachythreadcounter` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `replycount` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`threadid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `tachythreadpost`;
CREATE TABLE `tachythreadpost` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `lastposter` varchar(100) NOT NULL DEFAULT '',
  `lastpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastposterid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`threadid`),
  KEY `threadid` (`threadid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `tag`;
CREATE TABLE `tag` (
  `tagid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tagtext` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `canonicaltagid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`tagid`),
  UNIQUE KEY `tagtext` (`tagtext`),
  KEY `canonicaltagid` (`canonicaltagid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `tagcontent`;
CREATE TABLE `tagcontent` (
  `tagid` int(10) unsigned NOT NULL DEFAULT 0,
  `contenttypeid` int(10) unsigned NOT NULL,
  `contentid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`tagid`,`contenttypeid`,`contentid`),
  KEY `id_type_user` (`contentid`,`contenttypeid`,`userid`),
  KEY `user` (`userid`),
  KEY `dateline` (`dateline`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `tagsearch`;
CREATE TABLE `tagsearch` (
  `tagid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `tagid` (`tagid`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `template`;
CREATE TABLE `template` (
  `templateid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL DEFAULT '',
  `template` mediumtext NOT NULL,
  `version` varchar(30) NOT NULL DEFAULT '',
  `product` varchar(25) NOT NULL DEFAULT '',
  `styleid` smallint(6) NOT NULL DEFAULT 0,
  `template_un` mediumtext DEFAULT NULL,
  `templatetype` enum('template','stylevar','css','replacement') NOT NULL DEFAULT 'template',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `mergestatus` enum('none','merged','conflicted','ignored') NOT NULL DEFAULT 'none',
  PRIMARY KEY (`templateid`),
  UNIQUE KEY `title` (`title`,`styleid`,`templatetype`),
  KEY `styleid` (`styleid`)
) ENGINE=MyISAM AUTO_INCREMENT=7794 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `template_orig_2010`;
CREATE TABLE `template_orig_2010` (
  `templateid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL DEFAULT '',
  `template` mediumtext NOT NULL,
  `version` varchar(30) NOT NULL DEFAULT '',
  `product` varchar(25) NOT NULL DEFAULT '',
  `styleid` smallint(6) NOT NULL DEFAULT 0,
  `template_un` mediumtext DEFAULT NULL,
  `templatetype` enum('template','stylevar','css','replacement') NOT NULL DEFAULT 'template',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`templateid`),
  UNIQUE KEY `title` (`title`,`styleid`,`templatetype`)
) ENGINE=MyISAM AUTO_INCREMENT=4144 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `template_orig_3612`;
CREATE TABLE `template_orig_3612` (
  `templateid` int(10) unsigned NOT NULL,
  `title` varchar(100) NOT NULL DEFAULT '',
  `template` mediumtext NOT NULL,
  `version` varchar(30) NOT NULL DEFAULT '',
  `product` varchar(50) NOT NULL DEFAULT '',
  `styleid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `template_un` mediumtext NOT NULL,
  `templatetype` varchar(20) NOT NULL DEFAULT 'template',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`templateid`),
  KEY `styleid` (`styleid`,`title`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
DROP TABLE IF EXISTS `templatehistory`;
CREATE TABLE `templatehistory` (
  `templatehistoryid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `styleid` smallint(6) NOT NULL DEFAULT 0,
  `title` varchar(100) NOT NULL DEFAULT '',
  `template` mediumtext DEFAULT NULL,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `version` varchar(30) NOT NULL DEFAULT '',
  `comment` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`templatehistoryid`),
  KEY `title` (`title`,`styleid`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `templatemerge`;
CREATE TABLE `templatemerge` (
  `templateid` int(10) unsigned NOT NULL DEFAULT 0,
  `template` mediumtext DEFAULT NULL,
  `version` varchar(30) NOT NULL DEFAULT '',
  `savedtemplateid` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`templateid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `thread`;
CREATE TABLE `thread` (
  `threadid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(250) NOT NULL DEFAULT '',
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `forumid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `pollid` int(10) unsigned NOT NULL DEFAULT 0,
  `open` tinyint(4) NOT NULL DEFAULT 0,
  `replycount` int(10) unsigned NOT NULL DEFAULT 0,
  `postusername` varchar(100) NOT NULL DEFAULT '',
  `postuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `lastposter` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `iconid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `notes` varchar(250) NOT NULL DEFAULT '',
  `visible` smallint(6) NOT NULL DEFAULT 0,
  `sticky` smallint(6) NOT NULL DEFAULT 0,
  `votenum` smallint(5) unsigned NOT NULL DEFAULT 0,
  `votetotal` smallint(5) unsigned NOT NULL DEFAULT 0,
  `attach` smallint(5) unsigned NOT NULL DEFAULT 0,
  `firstpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `similar` varchar(55) NOT NULL DEFAULT '',
  `hiddencount` int(10) unsigned NOT NULL DEFAULT 0,
  `deletedcount` smallint(5) unsigned NOT NULL DEFAULT 0,
  `lastpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `prefixid` varchar(25) NOT NULL DEFAULT '',
  `taglist` mediumtext DEFAULT NULL,
  `lastposterid` int(10) unsigned NOT NULL DEFAULT 0,
  `keywords` mediumtext DEFAULT NULL,
  `postercount` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`threadid`),
  KEY `forumid` (`forumid`,`visible`,`sticky`,`lastpost`),
  KEY `postuserid` (`postuserid`),
  KEY `postuserid_2` (`postuserid`),
  KEY `pollid` (`pollid`),
  KEY `dateline` (`dateline`),
  KEY `prefixid` (`prefixid`,`forumid`),
  KEY `forumid_lastpost` (`forumid`,`lastpost`),
  KEY `lastpost` (`lastpost`)
) ENGINE=MyISAM AUTO_INCREMENT=1298108 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `threadrate`;
CREATE TABLE `threadrate` (
  `threadrateid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `vote` smallint(6) NOT NULL DEFAULT 0,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  PRIMARY KEY (`threadrateid`),
  KEY `threadid` (`threadid`,`userid`)
) ENGINE=MyISAM AUTO_INCREMENT=743303 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `threadread`;
CREATE TABLE `threadread` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `readtime` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`threadid`),
  KEY `readtime` (`readtime`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `threadredirect`;
CREATE TABLE `threadredirect` (
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  `expires` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`threadid`),
  KEY `expires` (`expires`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `threadviews`;
CREATE TABLE `threadviews` (
  `threadid` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `threadid` (`threadid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `upgradelog`;
CREATE TABLE `upgradelog` (
  `upgradelogid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `script` varchar(50) NOT NULL DEFAULT '',
  `steptitle` varchar(250) NOT NULL DEFAULT '',
  `step` smallint(5) unsigned NOT NULL DEFAULT 0,
  `startat` int(10) unsigned NOT NULL DEFAULT 0,
  `perpage` smallint(5) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `only` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`upgradelogid`),
  KEY `script` (`script`)
) ENGINE=MyISAM AUTO_INCREMENT=2825 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `user`;
CREATE TABLE `user` (
  `userid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `password` varchar(32) NOT NULL DEFAULT '',
  `email` varchar(100) NOT NULL DEFAULT '',
  `styleid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `parentemail` varchar(50) NOT NULL DEFAULT '',
  `homepage` varchar(100) NOT NULL DEFAULT '',
  `icq` varchar(20) NOT NULL DEFAULT '',
  `aim` varchar(20) NOT NULL DEFAULT '',
  `yahoo` varchar(32) NOT NULL DEFAULT '',
  `usertitle` varchar(250) NOT NULL DEFAULT '',
  `customtitle` smallint(6) NOT NULL DEFAULT 0,
  `joindate` int(10) unsigned NOT NULL DEFAULT 0,
  `daysprune` smallint(6) NOT NULL DEFAULT 0,
  `lastvisit` int(10) unsigned NOT NULL DEFAULT 0,
  `lastactivity` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpost` int(10) unsigned NOT NULL DEFAULT 0,
  `posts` int(10) unsigned NOT NULL DEFAULT 0,
  `timezoneoffset` varchar(4) NOT NULL DEFAULT '',
  `pmpopup` smallint(6) NOT NULL DEFAULT 0,
  `avatarid` smallint(6) NOT NULL DEFAULT 0,
  `options` int(10) unsigned NOT NULL DEFAULT 33570831,
  `birthday` varchar(10) NOT NULL DEFAULT '0000-00-00',
  `maxposts` smallint(6) NOT NULL DEFAULT -1,
  `startofweek` smallint(6) NOT NULL DEFAULT 1,
  `ipaddress` varchar(45) NOT NULL DEFAULT '',
  `referrerid` int(10) unsigned NOT NULL DEFAULT 0,
  `pmtotal` smallint(5) unsigned NOT NULL DEFAULT 0,
  `pmunread` smallint(5) unsigned NOT NULL DEFAULT 0,
  `passworddate` date NOT NULL DEFAULT '1000-01-01',
  `salt` char(30) NOT NULL DEFAULT '',
  `showvbcode` smallint(5) unsigned NOT NULL DEFAULT 0,
  `msn` varchar(100) NOT NULL DEFAULT '',
  `avatarrevision` int(10) unsigned NOT NULL DEFAULT 0,
  `membergroupids` varchar(250) NOT NULL DEFAULT '',
  `displaygroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `reputation` int(11) NOT NULL DEFAULT 10,
  `reputationlevelid` int(10) unsigned NOT NULL DEFAULT 1,
  `languageid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `threadedmode` smallint(5) unsigned NOT NULL DEFAULT 0,
  `emailstamp` int(10) unsigned NOT NULL DEFAULT 0,
  `autosubscribe` smallint(6) NOT NULL DEFAULT -1,
  `birthday_search` date NOT NULL DEFAULT '1000-01-01',
  `profilepicrevision` int(10) unsigned NOT NULL DEFAULT 0,
  `showbirthday` smallint(5) unsigned NOT NULL DEFAULT 2,
  `skype` varchar(32) NOT NULL DEFAULT '',
  `adminoptions` int(10) unsigned NOT NULL DEFAULT 0,
  `lastpostid` int(10) unsigned NOT NULL DEFAULT 0,
  `sigpicrevision` int(10) unsigned NOT NULL DEFAULT 0,
  `ipoints` int(10) unsigned NOT NULL DEFAULT 0,
  `infractions` int(10) unsigned NOT NULL DEFAULT 0,
  `warnings` int(10) unsigned NOT NULL DEFAULT 0,
  `infractiongroupids` varchar(255) NOT NULL DEFAULT '',
  `infractiongroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `profilevisits` int(10) unsigned NOT NULL DEFAULT 0,
  `friendcount` int(10) unsigned NOT NULL DEFAULT 0,
  `friendreqcount` int(10) unsigned NOT NULL DEFAULT 0,
  `vmunreadcount` int(10) unsigned NOT NULL DEFAULT 0,
  `vmmoderatedcount` int(10) unsigned NOT NULL DEFAULT 0,
  `socgroupinvitecount` int(10) unsigned NOT NULL DEFAULT 0,
  `socgroupreqcount` int(10) unsigned NOT NULL DEFAULT 0,
  `pcunreadcount` int(10) unsigned NOT NULL DEFAULT 0,
  `pcmoderatedcount` int(10) unsigned NOT NULL DEFAULT 0,
  `gmmoderatedcount` int(10) unsigned NOT NULL DEFAULT 0,
  `assetposthash` varchar(32) NOT NULL DEFAULT '',
  `fbuserid` varchar(255) NOT NULL,
  `fbjoindate` int(10) unsigned NOT NULL DEFAULT 0,
  `fbname` varchar(255) NOT NULL,
  `logintype` enum('vb','fb') NOT NULL DEFAULT 'vb',
  `fbaccesstoken` varchar(255) NOT NULL,
  `newrepcount` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`),
  KEY `usergroupid` (`usergroupid`),
  KEY `username` (`username`),
  KEY `birthday_search` (`birthday_search`),
  KEY `birthday` (`birthday`,`showbirthday`),
  KEY `referrerid` (`referrerid`),
  KEY `fbuserid` (`fbuserid`),
  KEY `email` (`email`),
  KEY `lastactivity` (`lastactivity`)
) ENGINE=MyISAM AUTO_INCREMENT=771692 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `useractivation`;
CREATE TABLE `useractivation` (
  `useractivationid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `activationid` varchar(40) NOT NULL DEFAULT '',
  `type` smallint(5) unsigned NOT NULL DEFAULT 0,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `emailchange` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`useractivationid`),
  UNIQUE KEY `userid` (`userid`,`type`)
) ENGINE=MyISAM AUTO_INCREMENT=924442 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `userban`;
CREATE TABLE `userban` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `displaygroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `adminid` int(10) unsigned NOT NULL DEFAULT 0,
  `bandate` int(10) unsigned NOT NULL DEFAULT 0,
  `liftdate` int(10) unsigned NOT NULL DEFAULT 0,
  `customtitle` smallint(6) NOT NULL DEFAULT 0,
  `usertitle` varchar(250) NOT NULL DEFAULT '',
  `reason` varchar(250) NOT NULL DEFAULT '',
  PRIMARY KEY (`userid`),
  KEY `liftdate` (`liftdate`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `userchangelog`;
CREATE TABLE `userchangelog` (
  `changeid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `fieldname` varchar(250) NOT NULL DEFAULT '',
  `newvalue` varchar(250) NOT NULL DEFAULT '',
  `oldvalue` varchar(250) NOT NULL DEFAULT '',
  `adminid` int(10) unsigned NOT NULL DEFAULT 0,
  `change_time` int(10) unsigned NOT NULL DEFAULT 0,
  `change_uniq` varchar(32) NOT NULL DEFAULT '',
  `ipaddress` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`changeid`),
  KEY `userid` (`userid`,`change_time`),
  KEY `change_time` (`change_time`),
  KEY `change_uniq` (`change_uniq`),
  KEY `fieldname` (`fieldname`,`change_time`),
  KEY `adminid` (`adminid`,`change_time`)
) ENGINE=MyISAM AUTO_INCREMENT=8 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usercss`;
CREATE TABLE `usercss` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `selector` varchar(30) NOT NULL DEFAULT '',
  `property` varchar(30) NOT NULL DEFAULT '',
  `value` varchar(255) NOT NULL DEFAULT '',
  `converted` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`,`selector`,`property`),
  KEY `property` (`property`,`userid`,`value`(20))
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usercsscache`;
CREATE TABLE `usercsscache` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `cachedcss` text DEFAULT NULL,
  `buildpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `userfield`;
CREATE TABLE `userfield` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `field1` mediumtext NOT NULL,
  `field2` mediumtext NOT NULL,
  `field3` mediumtext NOT NULL,
  `field4` mediumtext NOT NULL,
  `field5` mediumtext NOT NULL,
  `temp` mediumtext NOT NULL,
  `field6` mediumtext NOT NULL,
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usergroup`;
CREATE TABLE `usergroup` (
  `usergroupid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `title` char(100) NOT NULL DEFAULT '',
  `usertitle` char(100) NOT NULL DEFAULT '',
  `canmodifyprofile` smallint(6) NOT NULL DEFAULT 0,
  `pmsendmax` smallint(5) unsigned NOT NULL DEFAULT 5,
  `maxforwardpm` smallint(6) unsigned NOT NULL DEFAULT 5,
  `genericoptions` int(10) unsigned NOT NULL DEFAULT 0,
  `ispublicgroup` smallint(5) unsigned NOT NULL DEFAULT 0,
  `canoverride` smallint(5) unsigned NOT NULL DEFAULT 0,
  `description` char(250) NOT NULL DEFAULT '',
  `opentag` char(100) NOT NULL DEFAULT '',
  `closetag` char(100) NOT NULL DEFAULT '',
  `forumpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `pmpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `calendarpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `wolpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `adminpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `genericpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `signaturepermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `passwordexpires` smallint(5) unsigned NOT NULL DEFAULT 0,
  `passwordhistory` smallint(5) unsigned NOT NULL DEFAULT 0,
  `pmquota` smallint(5) unsigned NOT NULL DEFAULT 0,
  `attachlimit` int(10) unsigned NOT NULL DEFAULT 0,
  `avatarmaxwidth` smallint(5) unsigned NOT NULL DEFAULT 0,
  `avatarmaxheight` smallint(5) unsigned NOT NULL DEFAULT 0,
  `avatarmaxsize` int(10) unsigned NOT NULL DEFAULT 0,
  `profilepicmaxwidth` smallint(5) unsigned NOT NULL DEFAULT 0,
  `profilepicmaxheight` smallint(5) unsigned NOT NULL DEFAULT 0,
  `profilepicmaxsize` int(10) unsigned NOT NULL DEFAULT 0,
  `sigpicmaxwidth` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sigpicmaxheight` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sigpicmaxsize` int(10) unsigned NOT NULL DEFAULT 0,
  `sigmaximages` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sigmaxsizebbcode` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sigmaxchars` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sigmaxrawchars` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sigmaxlines` smallint(5) unsigned NOT NULL DEFAULT 0,
  `visitormessagepermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `socialgrouppermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `usercsspermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `albumpermissions` int(10) unsigned NOT NULL DEFAULT 0,
  `albumpicmaxwidth` smallint(5) unsigned NOT NULL DEFAULT 0,
  `albumpicmaxheight` smallint(5) unsigned NOT NULL DEFAULT 0,
  `albummaxpics` int(10) unsigned NOT NULL DEFAULT 0,
  `albummaxsize` int(10) unsigned NOT NULL DEFAULT 0,
  `genericpermissions2` int(10) unsigned NOT NULL DEFAULT 0,
  `pmthrottlequantity` int(10) unsigned NOT NULL DEFAULT 0,
  `groupiconmaxsize` int(10) unsigned NOT NULL DEFAULT 0,
  `maximumsocialgroups` int(10) unsigned NOT NULL DEFAULT 0,
  `sigmaxvideos` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`usergroupid`),
  KEY `showgroup` (`genericoptions`)
) ENGINE=MyISAM AUTO_INCREMENT=29 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usergroupleader`;
CREATE TABLE `usergroupleader` (
  `usergroupleaderid` smallint(5) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`usergroupleaderid`),
  KEY `ugl` (`userid`,`usergroupid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usergrouprequest`;
CREATE TABLE `usergrouprequest` (
  `usergrouprequestid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `usergroupid` smallint(5) unsigned NOT NULL DEFAULT 0,
  `reason` varchar(250) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`usergrouprequestid`),
  UNIQUE KEY `userid` (`userid`,`usergroupid`),
  KEY `usergroupid` (`usergroupid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `userlist`;
CREATE TABLE `userlist` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `relationid` int(10) unsigned NOT NULL DEFAULT 0,
  `type` enum('buddy','ignore') NOT NULL DEFAULT 'buddy',
  `friend` enum('yes','no','pending','denied') NOT NULL DEFAULT 'no',
  PRIMARY KEY (`userid`,`relationid`,`type`),
  KEY `userid` (`relationid`),
  KEY `relationid` (`relationid`,`type`,`friend`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usernote`;
CREATE TABLE `usernote` (
  `usernoteid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `posterid` int(10) unsigned NOT NULL DEFAULT 0,
  `username` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `message` mediumtext DEFAULT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `allowsmilies` smallint(6) NOT NULL DEFAULT 0,
  PRIMARY KEY (`usernoteid`),
  KEY `userid` (`userid`),
  KEY `posterid` (`posterid`)
) ENGINE=MyISAM AUTO_INCREMENT=871 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `userpromotion`;
CREATE TABLE `userpromotion` (
  `userpromotionid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `usergroupid` int(10) unsigned NOT NULL DEFAULT 0,
  `joinusergroupid` int(10) unsigned NOT NULL DEFAULT 0,
  `reputation` int(11) NOT NULL DEFAULT 0,
  `date` int(10) unsigned NOT NULL DEFAULT 0,
  `posts` int(10) unsigned NOT NULL DEFAULT 0,
  `strategy` smallint(6) NOT NULL DEFAULT 0,
  `type` smallint(6) NOT NULL DEFAULT 2,
  PRIMARY KEY (`userpromotionid`),
  KEY `usergroupid` (`usergroupid`)
) ENGINE=MyISAM AUTO_INCREMENT=7 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usertextfield`;
CREATE TABLE `usertextfield` (
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `subfolders` mediumtext DEFAULT NULL,
  `pmfolders` mediumtext DEFAULT NULL,
  `buddylist` mediumtext DEFAULT NULL,
  `ignorelist` mediumtext DEFAULT NULL,
  `signature` mediumtext DEFAULT NULL,
  `searchprefs` mediumtext DEFAULT NULL,
  `rank` mediumtext DEFAULT NULL,
  PRIMARY KEY (`userid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `usertitle`;
CREATE TABLE `usertitle` (
  `usertitleid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `minposts` int(10) unsigned NOT NULL DEFAULT 0,
  `title` char(250) NOT NULL DEFAULT '',
  PRIMARY KEY (`usertitleid`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `visitormessage`;
CREATE TABLE `visitormessage` (
  `vmid` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `postuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `postusername` varchar(100) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  `state` enum('visible','moderation','deleted') NOT NULL DEFAULT 'visible',
  `title` varchar(255) NOT NULL DEFAULT '',
  `pagetext` mediumtext DEFAULT NULL,
  `ipaddress` int(10) unsigned NOT NULL DEFAULT 0,
  `allowsmilie` smallint(5) unsigned NOT NULL DEFAULT 0,
  `reportthreadid` int(10) unsigned NOT NULL DEFAULT 0,
  `messageread` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`vmid`),
  KEY `postuserid` (`postuserid`,`userid`,`state`),
  KEY `userid` (`userid`,`dateline`,`state`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
DROP TABLE IF EXISTS `visitormessage_hash`;
CREATE TABLE `visitormessage_hash` (
  `postuserid` int(10) unsigned NOT NULL DEFAULT 0,
  `userid` int(10) unsigned NOT NULL DEFAULT 0,
  `dupehash` varchar(32) NOT NULL DEFAULT '',
  `dateline` int(10) unsigned NOT NULL DEFAULT 0,
  KEY `postuserid` (`postuserid`,`dupehash`),
  KEY `dateline` (`dateline`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
