SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=1;

-- Every developer and publisher named on the archived app and package pages,
-- de-duplicated (case / whitespace / entity / trademark-symbol differences merged).
ALTER TABLE developers ADD COLUMN IF NOT EXISTS website VARCHAR(500) NULL AFTER name;
ALTER TABLE publishers ADD COLUMN IF NOT EXISTS website VARCHAR(500) NULL AFTER name;

-- developers: 1494
INSERT IGNORE INTO developers (name, website) VALUES
('.dat', 'http://store.steampowered.com/search/?developer=.dat'),
('11 bit studios', 'http://store.steampowered.com/search/?developer=11%20bit%20studios'),
('14° East', 'http://store.steampowered.com/search/?developer=14%C2%B0%20East'),
('17-BIT', 'http://store.steampowered.com/search/?developer=17-BIT'),
('1C', 'http://store.steampowered.com/search/?developer=1C'),
('1C Company', 'http://store.steampowered.com/search/?developer=1C%20Company'),
('1C-Avalon', 'http://store.steampowered.com/search/?developer=1C-Avalon'),
('1C-SoftClub', 'http://store.steampowered.com/search/?developer=1C-SoftClub'),
('1C: Maddox Games', 'http://store.steampowered.com/search/?developer=1C%3A%20Maddox%20Games'),
('1C:InoCo', 'http://store.steampowered.com/search/?developer=1C%3AInoCo'),
('1C:Maddox Games', 'http://store.steampowered.com/search/?developer=1C%3AMaddox%20Games'),
('2 Dawn Studios', 'http://store.steampowered.com/search/?developer=2%20Dawn%20Studios'),
('24 Caret Games', 'http://store.steampowered.com/search/?developer=24%20Caret%20Games'),
('2chums', 'http://store.steampowered.com/search/?developer=2chums'),
('2D BOY', 'http://store.steampowered.com/search/?developer=2D%20BOY%20'),
('2DArray', 'http://store.steampowered.com/search/?developer=2DArray'),
('2DEngine.com', 'http://store.steampowered.com/search/?developer=2DEngine.com'),
('2K Australia', 'http://store.steampowered.com/search/?developer=2K%20Australia'),
('2K Boston', 'http://store.steampowered.com/search/?developer=2K%20Boston'),
('2K China', 'http://store.steampowered.com/search/?developer=2K%20China'),
('2K Czech', 'http://store.steampowered.com/search/?developer=2K%20Czech'),
('2K Marin', 'http://store.steampowered.com/search/?developer=2K%20Marin'),
('2K Sports', 'http://store.steampowered.com/search/?developer=2K%20Sports'),
('2x2 Games', 'http://store.steampowered.com/search/?developer=2x2%20Games'),
('2XL Games', 'http://store.steampowered.com/search/?developer=2XL%20Games'),
('3 Sprockets Pty Ltd', 'http://store.steampowered.com/search/?developer=3%20Sprockets%20Pty%20Ltd'),
('3000AD', 'http://store.steampowered.com/search/?developer=3000AD'),
('38 Studios', 'http://store.steampowered.com/search/?developer=38%20Studios'),
('3909', 'http://store.steampowered.com/search/?developer=3909'),
('3A Games', 'http://store.steampowered.com/search/?developer=3A%20Games'),
('3D Realms', 'http://store.steampowered.com/search/?developer=3D%20Realms'),
('3DTrains', 'http://store.steampowered.com/search/?developer=3DTrains'),
('4 Head Studios', 'http://store.steampowered.com/search/?developer=4%20Head%20Studios'),
('49 Games', 'http://store.steampowered.com/search/?developer=49%20Games'),
('4A Games', 'http://store.steampowered.com/search/?developer=4A%20Games'),
('4Head Studios', 'http://store.steampowered.com/search/?developer=4Head%20Studios'),
('4sdk', 'http://store.steampowered.com/search/?developer=4sdk'),
('5 Ants', 'http://store.steampowered.com/search/?developer=5%20Ants'),
('505 Games', 'http://store.steampowered.com/search/?developer=505%20Games'),
('5th Cell Media', 'http://store.steampowered.com/search/?developer=5th%20Cell%20Media'),
('773', 'http://store.steampowered.com/search/?developer=773'),
('777 Studios', 'http://store.steampowered.com/search/?developer=777%20Studios'),
('800 North and Digital Ranch', 'http://store.steampowered.com/search/?developer=800%20North%20and%20Digital%20Ranch'),
('8monkey Labs', 'http://store.steampowered.com/search/?developer=8monkey%20Labs'),
('8th Floor Games', 'http://store.steampowered.com/search/?developer=8th%20Floor%20Games'),
('][ Games Inc', 'http://store.steampowered.com/search/?developer=%5D%5B%20Games%20Inc'),
('Aartform', 'http://store.steampowered.com/search/?developer=Aartform'),
('Abbey Games', 'http://store.steampowered.com/search/?developer=Abbey%20Games'),
('Absolutist Ltd.', 'http://store.steampowered.com/search/?developer=Absolutist%20Ltd.'),
('Abstraction Games', 'http://store.steampowered.com/search/?developer=Abstraction%20Games'),
('Acclaim Studios Teeside', 'http://store.steampowered.com/search/?developer=Acclaim%20Studios%20Teeside'),
('ACD Systems International Inc.', 'http://store.steampowered.com/search/?developer=ACD%20Systems%20International%20Inc.'),
('ACE Team', 'http://store.steampowered.com/search/?developer=ACE%20Team'),
('Ackk Studios', 'http://store.steampowered.com/search/?developer=Ackk%20Studios'),
('Acony', 'http://store.steampowered.com/search/?developer=Acony'),
('ACONY Games', 'http://store.steampowered.com/search/?developer=ACONY%20Games'),
('Acquire', 'http://store.steampowered.com/search/?developer=Acquire'),
('ACQUIRE Corp.', 'http://store.steampowered.com/search/?developer=ACQUIRE%20Corp.'),
('Actalogic', 'http://store.steampowered.com/search/?developer=Actalogic'),
('Action Forms', 'http://store.steampowered.com/search/?developer=Action%20Forms'),
('Action Half-Life Team', 'http://store.steampowered.com/search/?developer=Action%20Half-Life%20Team'),
('Adam Foster', 'http://store.steampowered.com/search/?developer=Adam%20Foster'),
('Adrenaline Gamer', 'http://store.steampowered.com/search/?developer=Adrenaline%20Gamer'),
('Ageod', 'http://store.steampowered.com/search/?developer=Ageod'),
('Agharta Studio', 'http://store.steampowered.com/search/?developer=Agharta%20Studio'),
('Airtight Games', 'http://store.steampowered.com/search/?developer=Airtight%20Games'),
('Akella', 'http://store.steampowered.com/search/?developer=Akella'),
('Alan Edwardes', 'http://store.steampowered.com/search/?developer=Alan%20Edwardes'),
('Alawar', 'http://store.steampowered.com/search/?developer=Alawar'),
('Aleksey Abramenko', 'http://store.steampowered.com/search/?developer=Aleksey%20Abramenko'),
('Alexander Bruce', 'http://store.steampowered.com/search/?developer=Alexander%20Bruce'),
('Alexander Poysky', 'http://store.steampowered.com/search/?developer=Alexander%20Poysky'),
('Alexey Bokulev / Snowbird Games', 'http://store.steampowered.com/search/?developer=Alexey%20Bokulev%20%2F%20Snowbird%20Games'),
('Aliasworlds Entertainment', 'http://store.steampowered.com/search/?developer=Aliasworlds%20Entertainment'),
('Alientrap Games Inc', 'http://store.steampowered.com/search/?developer=Alientrap%20Games%20Inc'),
('Alkemi', 'http://store.steampowered.com/search/?developer=Alkemi'),
('All Aboard', 'http://store.steampowered.com/search/?developer=All%20Aboard'),
('AllAboard', 'http://store.steampowered.com/search/?developer=AllAboard'),
('Allegorithmic', 'http://store.steampowered.com/search/?developer=Allegorithmic'),
('Allgraf', 'http://store.steampowered.com/search/?developer=Allgraf'),
('Almost Human Games', 'http://store.steampowered.com/search/?developer=Almost%20Human%20Games'),
('ALTAR Games', 'http://store.steampowered.com/search/?developer=ALTAR%20Games'),
('Amanita Design', 'http://store.steampowered.com/search/?developer=Amanita%20Design'),
('Ambient Design Ltd.', 'http://store.steampowered.com/search/?developer=Ambient%20Design%20Ltd.'),
('AMPLITUDE Studios', 'http://store.steampowered.com/search/?developer=AMPLITUDE%20Studios'),
('Andrew Morrish', 'http://store.steampowered.com/search/?developer=Andrew%20Morrish'),
('Andrii Vintsevych', 'http://store.steampowered.com/search/?developer=Andrii%20Vintsevych'),
('Animation Arts', 'http://store.steampowered.com/search/?developer=Animation%20Arts'),
('Ankama Play', 'http://store.steampowered.com/search/?developer=Ankama%20Play'),
('Anuman', 'http://store.steampowered.com/search/?developer=Anuman'),
('Anuman / Microids', 'http://store.steampowered.com/search/?developer=Anuman%20%2F%20Microids'),
('Apus Software', 'http://store.steampowered.com/search/?developer=Apus%20Software'),
('Arachnid Games', 'http://store.steampowered.com/search/?developer=Arachnid%20Games'),
('Arcen Games, LLC', 'http://store.steampowered.com/search/?developer=Arcen%20Games%2C%20LLC'),
('Archive Entertainment', 'http://store.steampowered.com/search/?developer=Archive%20Entertainment'),
('ArenaNet®', 'http://store.steampowered.com/search/?developer=ArenaNet%C2%AE'),
('Arise', 'http://store.steampowered.com/search/?developer=Arise'),
('Arkane Studios', 'http://store.steampowered.com/search/?developer=Arkane%20Studios'),
('Arkavi Studios', 'http://store.steampowered.com/search/?developer=Arkavi%20Studios'),
('Arkedo', 'http://store.steampowered.com/search/?developer=Arkedo'),
('Armstrong Powerhouse', 'http://store.steampowered.com/search/?developer=Armstrong%20Powerhouse'),
('Army Game Studio', 'http://store.steampowered.com/search/?developer=Army%20Game%20Studio'),
('Arrowhead Game Studios', 'http://store.steampowered.com/search/?developer=Arrowhead%20Game%20Studios'),
('Artech Studios', 'http://store.steampowered.com/search/?developer=Artech%20Studios'),
('Artematica Entertainment', 'http://store.steampowered.com/search/?developer=Artematica%20Entertainment'),
('Artery Studios', 'http://store.steampowered.com/search/?developer=Artery%20Studios'),
('Artifice Studio', 'http://store.steampowered.com/search/?developer=Artifice%20Studio'),
('Artificial Mind', 'http://store.steampowered.com/search/?developer=Artificial%20Mind'),
('Artplant', 'http://store.steampowered.com/search/?developer=Artplant'),
('Artwaregames Inc.', 'http://store.steampowered.com/search/?developer=Artwaregames%20Inc.'),
('Ascaron', 'http://store.steampowered.com/search/?developer=Ascaron'),
('Ascaron Entertainment ltd.', 'http://store.steampowered.com/search/?developer=Ascaron%20Entertainment%20ltd.'),
('Ascaron Software', 'http://store.steampowered.com/search/?developer=Ascaron%20Software'),
('ASK Homework', 'http://store.steampowered.com/search/?developer=ASK%20Homework'),
('Asobo Studio SARL', 'http://store.steampowered.com/search/?developer=Asobo%20Studio%20SARL'),
('Aspyr (Mac)', 'https://store.steampowered.com/developer/Aspyr'),
('Aspyr Media, Inc.', 'http://store.steampowered.com/search/?developer=Aspyr%20Media%2C%20Inc.'),
('Aspyr Studios', 'http://store.steampowered.com/search/?developer=Aspyr%20Studios'),
('Astragon/TML Studios', 'http://store.steampowered.com/search/?developer=Astragon%2FTML%20Studios'),
('ASTRO PORT', 'http://store.steampowered.com/search/?developer=ASTRO%20PORT'),
('Asylum', 'http://store.steampowered.com/search/?developer=Asylum'),
('Atari', 'http://store.steampowered.com/search/?developer=Atari'),
('Aterdux Entertainment', 'http://store.steampowered.com/search/?developer=Aterdux%20Entertainment'),
('Atomic Games', 'http://store.steampowered.com/search/?developer=Atomic%20Games'),
('Atomic Motion', 'http://store.steampowered.com/search/?developer=Atomic%20Motion'),
('Atomix Productions', 'http://store.steampowered.com/search/?developer=Atomix%20Productions'),
('Auran Holdings Pty. Ltd.', 'http://store.steampowered.com/search/?developer=Auran%20Holdings%20Pty.%20Ltd.'),
('Auroch Digital', 'http://store.steampowered.com/search/?developer=Auroch%20Digital'),
('Avalanche', 'http://store.steampowered.com/search/?developer=Avalanche'),
('Avalanche Studios', 'http://store.steampowered.com/search/?developer=Avalanche%20Studios'),
('Avalon Style Entertainment', 'http://store.steampowered.com/search/?developer=Avalon%20Style%20Entertainment'),
('Aventurine SA', 'http://store.steampowered.com/search/?developer=Aventurine%20SA'),
('AWAR', 'http://store.steampowered.com/search/?developer=AWAR'),
('AWE Games', 'http://store.steampowered.com/search/?developer=AWE%20Games'),
('Awem Studio', 'http://store.steampowered.com/search/?developer=Awem%20Studio'),
('Awesome Games Studio', 'http://store.steampowered.com/search/?developer=Awesome%20Games%20Studio'),
('Axis Game Factory', 'http://store.steampowered.com/search/?developer=Axis%20Game%20Factory'),
('b-Alive', 'http://store.steampowered.com/search/?developer=b-Alive'),
('Babylon', 'http://store.steampowered.com/search/?developer=Babylon'),
('Bacon Wrapped Games', 'http://store.steampowered.com/search/?developer=Bacon%20Wrapped%20Games'),
('Badland Studio', 'http://store.steampowered.com/search/?developer=Badland%20Studio'),
('Bamtang', 'http://store.steampowered.com/search/?developer=Bamtang'),
('Basilisk Games', 'http://store.steampowered.com/search/?developer=Basilisk%20Games'),
('Battery Studio', 'http://store.steampowered.com/search/?developer=Battery%20Studio'),
('BattleGoat Studios', 'http://store.steampowered.com/search/?developer=BattleGoat%20Studios'),
('Beamdog', 'http://store.steampowered.com/search/?developer=Beamdog'),
('Beatnik Games', 'http://store.steampowered.com/search/?developer=Beatnik%20Games'),
('Beautiful Game Studios', 'http://store.steampowered.com/search/?developer=Beautiful%20Game%20Studios'),
('Beautifun Games', 'http://store.steampowered.com/search/?developer=Beautifun%20Games'),
('Bedlam Games', 'http://store.steampowered.com/search/?developer=Bedlam%20Games'),
('Beenox', 'http://store.steampowered.com/search/?developer=Beenox'),
('Behaviour', 'http://store.steampowered.com/search/?developer=Behaviour'),
('Behaviour Interactive', 'http://store.steampowered.com/search/?developer=Behaviour%20Interactive'),
('Behold Studios', 'http://store.steampowered.com/search/?developer=Behold%20Studios'),
('Ben Garney', 'http://store.steampowered.com/search/?developer=Ben%20Garney'),
('Ben Prunty Music', 'http://store.steampowered.com/search/?developer=Ben%20Prunty%20Music'),
('Benjamin Rivers', 'http://store.steampowered.com/search/?developer=Benjamin%20Rivers'),
('Best Way', 'http://store.steampowered.com/search/?developer=Best%20Way'),
('BetaDwarf', 'http://store.steampowered.com/search/?developer=BetaDwarf'),
('Bethesda Game Studios', 'http://store.steampowered.com/search/?developer=Bethesda%20Game%20Studios'),
('BG2 Team', 'http://store.steampowered.com/search/?developer=BG2%20Team'),
('Biart', 'http://store.steampowered.com/search/?developer=Biart'),
('Big Ben Interactive', 'http://store.steampowered.com/search/?developer=Big%20Ben%20Interactive'),
('Big Fat Alien', 'http://store.steampowered.com/search/?developer=Big%20Fat%20Alien'),
('Big Fish Games', 'http://store.steampowered.com/search/?developer=Big%20Fish%20Games'),
('Big Huge Games', 'http://store.steampowered.com/search/?developer=Big%20Huge%20Games'),
('Big Robot Ltd', 'http://store.steampowered.com/search/?developer=Big%20Robot%20Ltd'),
('Big Sandwich Games', 'http://store.steampowered.com/search/?developer=Big%20Sandwich%20Games'),
('Big Splash Games, LLC', 'http://store.steampowered.com/search/?developer=Big%20Splash%20Games%2C%20LLC'),
('BigAnt Studios', 'http://store.steampowered.com/search/?developer=BigAnt%20Studios'),
('Binary Fortress Software', 'http://store.steampowered.com/search/?developer=Binary%20Fortress%20Software'),
('Binary Takeover', 'http://store.steampowered.com/search/?developer=Binary%20Takeover'),
('BioWare', 'http://store.steampowered.com/search/?developer=BioWare'),
('BioWare Corporation', 'http://store.steampowered.com/search/?developer=BioWare%20Corporation'),
('Bit Blot, LLC', 'http://store.steampowered.com/search/?developer=Bit%20Blot%2C%20LLC'),
('bitComposer Games', 'http://store.steampowered.com/search/?developer=bitComposer%20Games'),
('BitSits Games', 'http://store.steampowered.com/search/?developer=BitSits%20Games'),
('Bizarre Creations', 'http://store.steampowered.com/search/?developer=Bizarre%20Creations'),
('BL-Logic', 'http://store.steampowered.com/search/?developer=BL-Logic'),
('Black Cat Games', 'http://store.steampowered.com/search/?developer=Black%20Cat%20Games'),
('Black Element', 'http://store.steampowered.com/search/?developer=Black%20Element'),
('Black Forest Games', 'http://store.steampowered.com/search/?developer=Black%20Forest%20Games'),
('Black Isle Studios', 'http://store.steampowered.com/search/?developer=Black%20Isle%20Studios'),
('Black Jacket Studios', 'http://store.steampowered.com/search/?developer=Black%20Jacket%20Studios'),
('Black Lion Studios', 'http://store.steampowered.com/search/?developer=Black%20Lion%20Studios'),
('Black Market Games', 'http://store.steampowered.com/search/?developer=Black%20Market%20Games'),
('Black Pants Game Studio', 'http://store.steampowered.com/search/?developer=Black%20Pants%20Game%20Studio'),
('Black Sea Studios Ltd', 'http://store.steampowered.com/search/?developer=Black%20Sea%20Studios%20Ltd'),
('Blackcow Studios', 'http://store.steampowered.com/search/?developer=Blackcow%20Studios'),
('Blackhole', 'http://store.steampowered.com/search/?developer=Blackhole'),
('Blacklight Studios', 'http://store.steampowered.com/search/?developer=Blacklight%20Studios'),
('BlackMark Studio', 'http://store.steampowered.com/search/?developer=BlackMark%20Studio'),
('BlackMill Games', 'http://store.steampowered.com/search/?developer=BlackMill%20Games'),
('Blackpipe', 'http://store.steampowered.com/search/?developer=Blackpipe'),
('Blackpowder Games', 'http://store.steampowered.com/search/?developer=Blackpowder%20Games'),
('Bleank', 'http://store.steampowered.com/search/?developer=Bleank'),
('Blendo Games', 'http://store.steampowered.com/search/?developer=Blendo%20Games'),
('Blind Mind Studios', 'http://store.steampowered.com/search/?developer=Blind%20Mind%20Studios'),
('BlinkWorks Media', 'http://store.steampowered.com/search/?developer=BlinkWorks%20Media'),
('Blit Software', 'http://store.steampowered.com/search/?developer=Blit%20Software');
INSERT IGNORE INTO developers (name, website) VALUES
('Blitz Games Studio, Ltd.', 'http://store.steampowered.com/search/?developer=Blitz%20Games%20Studio%2C%20Ltd.'),
('Blue Bottle Games', 'http://store.steampowered.com/search/?developer=Blue%20Bottle%20Games'),
('Blue Byte', 'http://store.steampowered.com/search/?developer=Blue%20Byte'),
('Blue Castle Games', 'http://store.steampowered.com/search/?developer=Blue%20Castle%20Games'),
('Blue Fang', 'http://store.steampowered.com/search/?developer=Blue%20Fang'),
('Blue Isle Studios', 'http://store.steampowered.com/search/?developer=Blue%20Isle%20Studios'),
('Blue Omega Entertainment', 'http://store.steampowered.com/search/?developer=Blue%20Omega%20Entertainment'),
('BlueByte', 'http://store.steampowered.com/search/?developer=BlueByte'),
('BlueGiant Interactive', 'http://store.steampowered.com/search/?developer=BlueGiant%20Interactive'),
('Bluehole, Inc.', 'http://store.steampowered.com/search/?developer=Bluehole%2C%20Inc.'),
('Blueline Games', 'http://store.steampowered.com/search/?developer=Blueline%20Games'),
('Bluestrike', 'http://store.steampowered.com/search/?developer=Bluestrike'),
('blurredVision', 'http://store.steampowered.com/search/?developer=blurredVision'),
('Bohemia Interactive', 'http://store.steampowered.com/search/?developer=Bohemia%20Interactive'),
('Bootsnake Games', 'http://store.steampowered.com/search/?developer=Bootsnake%20Games'),
('Born Ready Games Ltd.', 'http://store.steampowered.com/search/?developer=Born%20Ready%20Games%20Ltd.'),
('Boss Baddie', 'http://store.steampowered.com/search/?developer=Boss%20Baddie'),
('Bossa Studios', 'http://store.steampowered.com/search/?developer=Bossa%20Studios'),
('Brady Games', 'http://store.steampowered.com/search/?developer=Brady%20Games'),
('Brain Candy', 'http://store.steampowered.com/search/?developer=Brain%20Candy'),
('Brain Slap Studio', 'http://store.steampowered.com/search/?developer=Brain%20Slap%20Studio'),
('BrainBread Team', 'http://store.steampowered.com/search/?developer=BrainBread%20Team'),
('BrainDistrict', 'http://store.steampowered.com/search/?developer=BrainDistrict'),
('Brandon Brizzi', 'http://store.steampowered.com/search/?developer=Brandon%20Brizzi'),
('Brawsome', 'http://store.steampowered.com/search/?developer=Brawsome'),
('BreakAway Games', 'http://store.steampowered.com/search/?developer=BreakAway%20Games'),
('Brian Cronin', 'http://store.steampowered.com/search/?developer=Brian%20Cronin'),
('Bright Future', 'http://store.steampowered.com/search/?developer=Bright%20Future'),
('Bright Future GmbH', 'http://store.steampowered.com/search/?developer=Bright%20Future%20GmbH'),
('Brightside Games', 'http://store.steampowered.com/search/?developer=Brightside%20Games'),
('Broken Rules', 'http://store.steampowered.com/search/?developer=Broken%20Rules'),
('BUGBEAR', 'http://store.steampowered.com/search/?developer=BUGBEAR'),
('Bugbear Entertainment', 'http://store.steampowered.com/search/?developer=Bugbear%20Entertainment'),
('Buka', 'http://store.steampowered.com/search/?developer=Buka'),
('Burut CT', 'http://store.steampowered.com/search/?developer=Burut%20CT'),
('BWF/Dreamlore/N-Game', 'http://store.steampowered.com/search/?developer=BWF%2FDreamlore%2FN-Game'),
('Cadenza Interactive', 'http://store.steampowered.com/search/?developer=Cadenza%20Interactive'),
('Cakewalk', 'http://store.steampowered.com/search/?developer=Cakewalk'),
('Camel101 LLC', 'http://store.steampowered.com/search/?developer=Camel101%20LLC'),
('Candygun Games', 'http://store.steampowered.com/search/?developer=Candygun%20Games'),
('Capcom', 'http://store.steampowered.com/search/?developer=Capcom'),
('CAPCOM Co., Ltd.', 'http://store.steampowered.com/search/?developer=CAPCOM%20Co.%2C%20Ltd.'),
('Capcom U.S.A., Inc.', 'http://store.steampowered.com/search/?developer=Capcom%20U.S.A.%2C%20Inc.'),
('Capcom Vancouver', 'http://store.steampowered.com/search/?developer=Capcom%20Vancouver'),
('Capybara', 'http://store.steampowered.com/search/?developer=Capybara'),
('Capybara Games', 'http://store.steampowered.com/search/?developer=Capybara%20Games'),
('Carbon Games', 'http://store.steampowered.com/search/?developer=Carbon%20Games'),
('Cardboard Computer', 'http://store.steampowered.com/search/?developer=Cardboard%20Computer'),
('Carlsen Games', 'http://store.steampowered.com/search/?developer=Carlsen%20Games'),
('Cateia Games', 'http://store.steampowered.com/search/?developer=Cateia%20Games'),
('Cauldron', 'http://store.steampowered.com/search/?developer=Cauldron'),
('CCP', 'http://store.steampowered.com/search/?developer=CCP'),
('CD Projekt RED', 'http://store.steampowered.com/search/?developer=CD%20Projekt%20RED'),
('Cellar Door Games', 'http://store.steampowered.com/search/?developer=Cellar%20Door%20Games'),
('Centauri Production', 'http://store.steampowered.com/search/?developer=Centauri%20Production'),
('Certain Affinity™', 'http://store.steampowered.com/search/?developer=Certain%20Affinity%E2%84%A2'),
('Chad Alan Cuddigan', 'http://store.steampowered.com/search/?developer=Chad%20Alan%20Cuddigan'),
('Chainsawesome Games', 'http://store.steampowered.com/search/?developer=Chainsawesome%20Games'),
('ChangYou.com (US), Inc. (GameFuse.com)', 'http://store.steampowered.com/search/?developer=ChangYou.com%20%28US%29%2C%20Inc.%20%28GameFuse.com%29'),
('Chaos Concept', 'http://store.steampowered.com/search/?developer=Chaos%20Concept'),
('Chasing Carrots', 'http://store.steampowered.com/search/?developer=Chasing%20Carrots'),
('Cherry Pop Games', 'http://store.steampowered.com/search/?developer=Cherry%20Pop%20Games'),
('Christine Love', 'http://store.steampowered.com/search/?developer=Christine%20Love'),
('Chronic Logic', 'http://store.steampowered.com/search/?developer=Chronic%20Logic'),
('CI Games', 'http://store.steampowered.com/search/?developer=CI%20Games'),
('Cinemax', 'http://www.cinemax.cz/default.asp?eng'),
('CINEMAX, s.r.o.', 'http://store.steampowered.com/search/?developer=CINEMAX%2C%20s.r.o.'),
('Cipher Prime Studios', 'http://store.steampowered.com/search/?developer=Cipher%20Prime%20Studios'),
('Citeremis Inc.', 'http://store.steampowered.com/search/?developer=Citeremis%20Inc.'),
('City Interactive', 'http://store.steampowered.com/search/?developer=City%20Interactive'),
('City Interactive S.A.', 'http://store.steampowered.com/search/?developer=City%20Interactive%20S.A.'),
('CJ Game Lab', 'http://store.steampowered.com/search/?developer=CJ%20Game%20Lab'),
('CJ GameLab', 'http://store.steampowered.com/search/?developer=CJ%20GameLab'),
('CJ GamesLab', 'http://store.steampowered.com/search/?developer=CJ%20GamesLab'),
('CJ Internet Game Studio', 'http://store.steampowered.com/search/?developer=CJ%20Internet%20Game%20Studio'),
('Clear Crown Studios', 'http://store.steampowered.com/search/?developer=Clear%20Crown%20Studios'),
('Cliffhanger Productions', 'http://store.steampowered.com/search/?developer=Cliffhanger%20Productions'),
('Climax Studios', 'http://store.steampowered.com/search/?developer=Climax%20Studios'),
('Clockstone', 'http://store.steampowered.com/search/?developer=Clockstone'),
('ClockStone Studios', 'http://store.steampowered.com/search/?developer=ClockStone%20Studios'),
('Cloud 9 Studio', 'http://store.steampowered.com/search/?developer=Cloud%209%20Studio'),
('Cobra Mobile', 'http://store.steampowered.com/search/?developer=Cobra%20Mobile'),
('Cobra Mobile Limited', 'http://store.steampowered.com/search/?developer=Cobra%20Mobile%20Limited'),
('Cockroach Ink.', 'http://store.steampowered.com/search/?developer=Cockroach%20Ink.'),
('Code Avarice', 'http://store.steampowered.com/search/?developer=Code%20Avarice'),
('CodeBrush Games', 'http://store.steampowered.com/search/?developer=CodeBrush%20Games'),
('CodeHatch', 'http://store.steampowered.com/search/?developer=CodeHatch'),
('Codemasters', 'http://store.steampowered.com/search/?developer=Codemasters'),
('Codemasters - Birmingham Studio', 'http://store.steampowered.com/search/?developer=Codemasters%20-%20Birmingham%20Studio'),
('Codemasters Action Studio', 'http://store.steampowered.com/search/?developer=Codemasters%20Action%20Studio'),
('Codemasters Birmingham', 'http://store.steampowered.com/search/?developer=Codemasters%20Birmingham'),
('Codemasters Racing', 'http://store.steampowered.com/search/?developer=Codemasters%20Racing'),
('Codemasters Racing Studio', 'http://store.steampowered.com/search/?developer=Codemasters%20Racing%20Studio'),
('Codemasters Studios', 'http://store.steampowered.com/search/?developer=Codemasters%20Studios'),
('Coffee Stain Studios', 'http://store.steampowered.com/search/?developer=Coffee%20Stain%20Studios'),
('Cold Beam Games', 'http://store.steampowered.com/search/?developer=Cold%20Beam%20Games'),
('Colibri Games', 'http://store.steampowered.com/search/?developer=Colibri%20Games'),
('Colin Northway with art by Thomas Shahan', 'http://store.steampowered.com/search/?developer=Colin%20Northway%20with%20art%20by%20Thomas%20Shahan'),
('Colossai Studio', 'http://store.steampowered.com/search/?developer=Colossai%20Studio'),
('Colossal Order Ltd.', 'http://store.steampowered.com/search/?developer=Colossal%20Order%20Ltd.'),
('Compulsion Games', 'http://store.steampowered.com/search/?developer=Compulsion%20Games'),
('Copenhagen Game Collective', 'http://store.steampowered.com/search/?developer=Copenhagen%20Game%20Collective'),
('Core Design', 'http://store.steampowered.com/search/?developer=Core%20Design'),
('Coreplay', 'http://store.steampowered.com/search/?developer=Coreplay'),
('Coreplay GmbH', 'http://store.steampowered.com/search/?developer=Coreplay%20GmbH'),
('Cornfox & Brothers Ltd.', 'http://store.steampowered.com/search/?developer=%20Cornfox%20%26%20Brothers%20Ltd.'),
('Crackpot Entertainment', 'http://store.steampowered.com/search/?developer=Crackpot%20Entertainment'),
('Crafty Studios', 'http://store.steampowered.com/search/?developer=Crafty%20Studios'),
('Crankshaft Games', 'http://store.steampowered.com/search/?developer=Crankshaft%20Games'),
('Crazy Viking Studios', 'http://store.steampowered.com/search/?developer=Crazy%20Viking%20Studios'),
('Creat Studios Inc', 'http://store.steampowered.com/search/?developer=Creat%20Studios%20Inc'),
('Creative Assembly', 'http://store.steampowered.com/search/?developer=Creative%20Assembly'),
('Creative Assembly, PC Port - Hardlight', 'http://store.steampowered.com/search/?developer=Creative%20Assembly%2C%20PC%20Port%20-%20Hardlight'),
('Crescent Moon Games', 'http://store.steampowered.com/search/?developer=Crescent%20Moon%20Games'),
('Criterion Games', 'http://store.steampowered.com/search/?developer=Criterion%20Games'),
('Critical Studio', 'http://store.steampowered.com/search/?developer=Critical%20Studio'),
('Crocodile Entertainment', 'http://store.steampowered.com/search/?developer=Crocodile%20Entertainment'),
('Croteam', 'http://store.steampowered.com/search/?developer=Croteam'),
('Crunching Koalas', 'http://store.steampowered.com/search/?developer=Crunching%20Koalas'),
('Cryptic Sea', 'http://store.steampowered.com/search/?developer=Cryptic%20Sea'),
('Cryptic Studios', 'http://store.steampowered.com/search/?developer=Cryptic%20Studios'),
('Crystal Dynamics', 'http://store.steampowered.com/search/?developer=Crystal%20Dynamics'),
('Crystal Dynamics Inc.', 'http://store.steampowered.com/search/?developer=Crystal%20Dynamics%20Inc.'),
('Crystal Empire Games', 'http://store.steampowered.com/search/?developer=Crystal%20Empire%20Games'),
('Crytek', 'http://store.steampowered.com/search/?developer=Crytek'),
('Crytek Studios', 'http://store.steampowered.com/search/?developer=Crytek%20Studios'),
('CSR-Studios', 'http://store.steampowered.com/search/?developer=CSR-Studios'),
('Cube Roots', 'http://store.steampowered.com/search/?developer=Cube%20Roots'),
('Curve Studios', 'http://store.steampowered.com/search/?developer=Curve%20Studios'),
('Cyan Worlds', 'http://store.steampowered.com/search/?developer=Cyan%20Worlds'),
('Cyanide', 'http://store.steampowered.com/search/?developer=Cyanide'),
('Cyanide Montreal', 'http://store.steampowered.com/search/?developer=Cyanide%20Montreal%20'),
('Cyanide Studio', 'http://store.steampowered.com/search/?developer=Cyanide%20Studio'),
('Cyanide Studio - Spiders Studios', 'http://store.steampowered.com/search/?developer=Cyanide%20Studio%20-%20Spiders%20Studios'),
('Cyanide Studios', 'http://store.steampowered.com/search/?developer=Cyanide%20Studios'),
('CyberConnect 2', 'http://store.steampowered.com/search/?developer=CyberConnect%202'),
('Cyberlore', 'http://store.steampowered.com/search/?developer=Cyberlore'),
('CyberSports Ltd.', 'http://store.steampowered.com/search/?developer=CyberSports%20Ltd.'),
('D3', 'http://store.steampowered.com/search/?developer=D3'),
('D3Publisher of America, Inc.', 'http://store.steampowered.com/search/?developer=D3Publisher%20of%20America%2C%20Inc.'),
('Daedalic Entertainment', 'http://store.steampowered.com/search/?developer=Daedalic%20Entertainment'),
('Dagger Games', 'http://store.steampowered.com/search/?developer=Dagger%20Games'),
('Dancing Dots', 'http://store.steampowered.com/search/?developer=Dancing%20Dots'),
('Dark Artz Entertainment', 'http://store.steampowered.com/search/?developer=Dark%20Artz%20Entertainment'),
('Dark Castle Software', 'http://store.steampowered.com/search/?developer=Dark%20Castle%20Software'),
('Dark Energy Digital Ltd.', 'http://store.steampowered.com/search/?developer=Dark%20Energy%20Digital%20Ltd.'),
('Dark Vale Games', 'http://store.steampowered.com/search/?developer=Dark%20Vale%20Games'),
('Dark Water Studios, Ltd.', 'http://store.steampowered.com/search/?developer=Dark%20Water%20Studios%2C%20Ltd.'),
('Darkest Hour Team', 'http://store.steampowered.com/search/?developer=Darkest%20Hour%20Team'),
('DarkGod', 'http://store.steampowered.com/search/?developer=DarkGod'),
('Darkling Room', 'http://store.steampowered.com/search/?developer=Darkling%20Room'),
('Darkworks', 'http://store.steampowered.com/search/?developer=Darkworks'),
('Data Realms, LLC', 'http://store.steampowered.com/search/?developer=Data%20Realms%2C%20LLC'),
('David Williamson', 'http://store.steampowered.com/search/?developer=David%20Williamson'),
('Day 1 Studios', 'http://store.steampowered.com/search/?developer=Day%201%20Studios'),
('Days of Wonder', 'http://store.steampowered.com/search/?developer=Days%20of%20Wonder'),
('Dead Mage', 'http://store.steampowered.com/search/?developer=Dead%20Mage'),
('Dead Shark Triplepunch', 'http://store.steampowered.com/search/?developer=Dead%20Shark%20Triplepunch'),
('Deadline Games', 'http://store.steampowered.com/search/?developer=Deadline%20Games'),
('Deck 13', 'http://store.steampowered.com/search/?developer=Deck%2013'),
('Deck 13 Interactive', 'http://store.steampowered.com/search/?developer=Deck%2013%20Interactive'),
('Dedication Games', 'http://store.steampowered.com/search/?developer=Dedication%20Games'),
('Deep Red Limited', 'http://store.steampowered.com/search/?developer=Deep%20Red%20Limited'),
('Deep Silver Volition', 'http://store.steampowered.com/search/?developer=Deep%20Silver%20Volition'),
('Deepred', 'http://store.steampowered.com/search/?developer=Deepred'),
('Defence Alliance Team', 'http://store.steampowered.com/search/?developer=Defence%20Alliance%20Team'),
('Degica', 'http://store.steampowered.com/search/?developer=Degica'),
('Dejobaan Games, LLC', 'http://store.steampowered.com/search/?developer=Dejobaan%20Games%2C%20LLC'),
('Dekovir Entertainment', 'http://store.steampowered.com/search/?developer=Dekovir%20Entertainment'),
('Demiurge Studios', 'http://store.steampowered.com/search/?developer=Demiurge%20Studios'),
('Dennaton Games', 'http://store.steampowered.com/search/?developer=Dennaton%20Games'),
('Destrax Games', 'http://store.steampowered.com/search/?developer=Destrax%20Games'),
('Devil''s Details', 'http://store.steampowered.com/search/?developer=Devil%27s%20Details'),
('Dialogue Design', 'http://store.steampowered.com/search/?developer=Dialogue%20Design'),
('DICE', 'http://store.steampowered.com/search/?developer=DICE'),
('DiezelPower', 'http://store.steampowered.com/search/?developer=DiezelPower'),
('Digital Arrow', 'http://store.steampowered.com/search/?developer=Digital%20Arrow'),
('Digital Eel', 'http://store.steampowered.com/search/?developer=Digital%20Eel'),
('Digital Extremes', 'http://store.steampowered.com/search/?developer=Digital%20Extremes'),
('Digital Leisure Inc.', 'http://store.steampowered.com/search/?developer=Digital%20Leisure%20Inc.'),
('Digital Paintball Team', 'http://store.steampowered.com/search/?developer=Digital%20Paintball%20Team'),
('Digital Reality', 'http://store.steampowered.com/search/?developer=Digital%20Reality'),
('Digital Reality Software & Playbox', 'http://store.steampowered.com/search/?developer=Digital%20Reality%20Software%20%26%20Playbox'),
('Digital Traction', 'http://store.steampowered.com/search/?developer=Digital%20Traction'),
('Digital Train Model', 'http://store.steampowered.com/search/?developer=Digital%20Train%20Model'),
('Digital Train Models', 'http://store.steampowered.com/search/?developer=Digital%20Train%20Models'),
('Digitalmindsoft', 'http://store.steampowered.com/search/?developer=Digitalmindsoft'),
('DigitalTrainModel', 'http://store.steampowered.com/search/?developer=DigitalTrainModel'),
('Dmytry Lavrov', 'http://store.steampowered.com/search/?developer=Dmytry%20Lavrov'),
('DnS Development', 'http://store.steampowered.com/search/?developer=DnS%20Development'),
('Doctor Entertainment', 'http://store.steampowered.com/search/?developer=Doctor%20Entertainment'),
('Doctor Entertainment AB', 'http://store.steampowered.com/search/?developer=Doctor%20Entertainment%20AB'),
('DONTNOD Entertainment', 'http://store.steampowered.com/search/?developer=DONTNOD%20Entertainment'),
('DotEmu', 'http://store.steampowered.com/search/?developer=DotEmu'),
('Double Fine', 'http://store.steampowered.com/search/?developer=Double%20Fine'),
('Double Fine Productions', 'http://store.steampowered.com/search/?developer=Double%20Fine%20Productions'),
('Double Helix Games', 'http://store.steampowered.com/search/?developer=Double%20Helix%20Games'),
('DoubleDutch Games', 'http://store.steampowered.com/search/?developer=DoubleDutch%20Games'),
('doublesix', 'http://store.steampowered.com/search/?developer=doublesix'),
('Doublesix Games', 'http://store.steampowered.com/search/?developer=Doublesix%20Games');
INSERT IGNORE INTO developers (name, website) VALUES
('DPad Studios', 'http://store.steampowered.com/search/?developer=DPad%20Studios'),
('Dragonfly', 'http://store.steampowered.com/search/?developer=Dragonfly'),
('Dream Forge Entertainment, LLC', 'http://store.steampowered.com/search/?developer=Dream%20Forge%20Entertainment%2C%20LLC'),
('Dreamatrix', 'http://store.steampowered.com/search/?developer=Dreamatrix'),
('Dreampainters', 'http://store.steampowered.com/search/?developer=Dreampainters'),
('DrinkBox Studios', 'http://store.steampowered.com/search/?developer=DrinkBox%20Studios'),
('Droqen', 'http://store.steampowered.com/search/?developer=Droqen'),
('DTP', 'http://store.steampowered.com/search/?developer=DTP'),
('dtp – young entertainment Gmbh & Co. KG', 'http://store.steampowered.com/search/?developer=dtp%20%E2%80%93%20young%20entertainment%20Gmbh%20%26%20Co.%20KG'),
('Dumb and Fat Games', 'http://store.steampowered.com/search/?developer=Dumb%20and%20Fat%20Games'),
('Dust Devil Studios Inc.', 'http://store.steampowered.com/search/?developer=Dust%20Devil%20Studios%20Inc.'),
('Dylan Fitterer', 'http://store.steampowered.com/search/?developer=Dylan%20Fitterer'),
('Dystopia Team', 'http://store.steampowered.com/search/?developer=Dystopia%20Team'),
('EA - Maxis', 'http://store.steampowered.com/search/?developer=EA%20-%20Maxis'),
('EA Black Box', 'http://store.steampowered.com/search/?developer=EA%20Black%20Box'),
('EA Los Angeles', 'http://store.steampowered.com/search/?developer=EA%20Los%20Angeles'),
('EA Phenomic', 'http://store.steampowered.com/search/?developer=EA%20Phenomic'),
('EA Redwood Shores', 'http://store.steampowered.com/search/?developer=EA%20Redwood%20Shores'),
('Eagle Dynamics', 'http://store.steampowered.com/search/?developer=Eagle%20Dynamics'),
('Earth''s Special Forces Team', 'http://store.steampowered.com/search/?developer=Earth%27s%20Special%20Forces%20Team'),
('Easy Company', 'http://store.steampowered.com/search/?developer=Easy%20Company'),
('EasyGameStation', 'http://store.steampowered.com/search/?developer=EasyGameStation'),
('Eclipse Games', 'http://store.steampowered.com/search/?developer=Eclipse%20Games'),
('Ed Key and David Kanaga', 'http://store.steampowered.com/search/?developer=Ed%20Key%20and%20David%20Kanaga'),
('Edelweiss', 'http://store.steampowered.com/search/?developer=Edelweiss'),
('Eden Games', 'http://store.steampowered.com/search/?developer=Eden%20Games'),
('Eden Industries', 'http://store.steampowered.com/search/?developer=Eden%20Industries'),
('Eden Studios', 'http://store.steampowered.com/search/?developer=Eden%20Studios'),
('Edge of Reality', 'http://store.steampowered.com/search/?developer=Edge%20of%20Reality'),
('Edmund McMillen and Florian Himsl', 'http://store.steampowered.com/search/?developer=Edmund%20McMillen%20and%20Florian%20Himsl'),
('Edmund McMillen, Florian Himsl', 'http://store.steampowered.com/search/?developer=Edmund%20McMillen%2C%20Florian%20Himsl'),
('Edmund McMillen, Tyler Glaiel', 'http://store.steampowered.com/search/?developer=Edmund%20McMillen%2C%20Tyler%20Glaiel'),
('Eggtooth Team', 'http://store.steampowered.com/search/?developer=Eggtooth%20Team'),
('Egosoft', 'http://store.steampowered.com/search/?developer=Egosoft'),
('Eidos Interactive', 'http://store.steampowered.com/search/?developer=Eidos%20Interactive'),
('Eidos Montreal', 'http://store.steampowered.com/search/?developer=Eidos%20Montreal'),
('Eidos Studio Hungary', 'http://store.steampowered.com/search/?developer=Eidos%20Studio%20Hungary'),
('Eidos-Montréal', 'http://store.steampowered.com/search/?developer=Eidos-Montr%C3%A9al'),
('EightyEightGames', 'http://store.steampowered.com/search/?developer=EightyEightGames'),
('Eipix', 'http://store.steampowered.com/search/?developer=Eipix'),
('Eko Software', 'http://store.steampowered.com/search/?developer=Eko%20Software'),
('Elecorn', 'http://store.steampowered.com/search/?developer=Elecorn'),
('Electronic Arts', 'http://store.steampowered.com/search/?developer=Electronic%20Arts'),
('Electronic Paradise', 'http://store.steampowered.com/search/?developer=Electronic%20Paradise'),
('Elemental Games', 'http://store.steampowered.com/search/?developer=Elemental%20Games'),
('Elephant Games', 'http://store.steampowered.com/search/?developer=Elephant%20Games'),
('Elite Games Team', 'http://store.steampowered.com/search/?developer=Elite%20Games%20Team'),
('Elixir Studios', 'http://store.steampowered.com/search/?developer=Elixir%20Studios'),
('Empires', 'http://store.steampowered.com/search/?developer=Empires'),
('Empty Clip Studios', 'http://store.steampowered.com/search/?developer=Empty%20Clip%20Studios'),
('Endless Loop Studios', 'http://store.steampowered.com/search/?developer=Endless%20Loop%20Studios'),
('Endlessfluff Games', 'http://store.steampowered.com/search/?developer=Endlessfluff%20Games'),
('Engient, Inc', 'http://store.steampowered.com/search/?developer=Engient%2C%20Inc'),
('Enigma SP', 'http://store.steampowered.com/search/?developer=Enigma%20SP'),
('Enlight Software Limited', 'http://store.steampowered.com/search/?developer=Enlight%20Software%20Limited%20'),
('Ensemble Studios', 'http://store.steampowered.com/search/?developer=Hidden%20Path%20Entertainment%2C%20Ensemble%20Studios'),
('Enterbrain', 'http://store.steampowered.com/search/?developer=Enterbrain'),
('Entheogen Studios LLC', 'http://store.steampowered.com/search/?developer=Entheogen%20Studios%20LLC'),
('Epic Games, Inc.', 'http://store.steampowered.com/search/?developer=Epic%20Games%2C%20Inc.'),
('Epiphany Games', 'http://store.steampowered.com/search/?developer=Epiphany%20Games'),
('Eric Chahi', 'http://store.steampowered.com/search/?developer=Eric%20Chahi'),
('Eric Hartman', 'http://store.steampowered.com/search/?developer=Eric%20Hartman'),
('Erik Svedäng', 'http://store.steampowered.com/search/?developer=Erik%20Sved%C3%A4ng'),
('ES Team', 'http://store.steampowered.com/search/?developer=ES%20Team'),
('Eugen Systems', 'http://store.steampowered.com/search/?developer=Eugen%20Systems'),
('Eurocom', 'http://store.steampowered.com/search/?developer=Eurocom'),
('Eutechnyx', 'http://store.steampowered.com/search/?developer=Eutechnyx'),
('Ex Nihilo', 'http://store.steampowered.com/search/?developer=Ex%20Nihilo'),
('Exato Games Studio', 'http://store.steampowered.com/search/?developer=Exato%20Games%20Studio'),
('Excalibur Publishing', 'http://store.steampowered.com/search/?developer=Excalibur%20Publishing'),
('exDream', 'http://store.steampowered.com/search/?developer=exDream'),
('ExDream GmbH', 'http://store.steampowered.com/search/?developer=ExDream%20GmbH'),
('Exkee', 'http://store.steampowered.com/search/?developer=Exkee'),
('EXOR Studios', 'http://store.steampowered.com/search/?developer=EXOR%20Studios'),
('exosyphen studios', 'http://store.steampowered.com/search/?developer=exosyphen%20studios'),
('Extend Studio', 'http://store.steampowered.com/search/?developer=Extend%20Studio'),
('Eyebrow Interactive', 'http://store.steampowered.com/search/?developer=Eyebrow%20Interactive'),
('Eyedentity Games Inc.', 'http://store.steampowered.com/search/?developer=Eyedentity%20Games%20Inc.'),
('Facepunch Studios', 'http://store.steampowered.com/search/?developer=Facepunch%20Studios'),
('Fakt Software', 'http://store.steampowered.com/search/?developer=Fakt%20Software'),
('FALLEN EARTH, LLC', 'http://store.steampowered.com/search/?developer=FALLEN%20EARTH%2C%20LLC'),
('FarSight Studios', 'http://store.steampowered.com/search/?developer=FarSight%20Studios'),
('Fatshark', 'http://store.steampowered.com/search/?developer=Fatshark'),
('Feral Interactive (Linux)', 'https://store.steampowered.com/developer/feralinteractive'),
('Feral Interactive (Mac)', 'https://store.steampowered.com/search/?developer=Feral%20Interactive%20%28Mac%29'),
('Final Boss Entertainment', 'http://store.steampowered.com/search/?developer=Final%20Boss%20Entertainment'),
('Final Form Games', 'http://store.steampowered.com/search/?developer=Final%20Form%20Games'),
('Finn Morgan', 'http://store.steampowered.com/search/?developer=Finn%20Morgan'),
('Firaxis', 'http://store.steampowered.com/search/?developer=Firaxis'),
('Firaxis Games', 'http://store.steampowered.com/search/?developer=Firaxis%20Games'),
('Fire Hose Games', 'http://store.steampowered.com/search/?developer=Fire%20Hose%20Games'),
('Firearms Team', NULL),
('Firebrand Games', 'http://store.steampowered.com/search/?developer=Firebrand%20Games'),
('Firedance Games', 'http://store.steampowered.com/search/?developer=Firedance%20Games'),
('FireFly Studios', 'http://store.steampowered.com/search/?developer=FireFly%20Studios'),
('Firemint', 'http://store.steampowered.com/search/?developer=Firemint'),
('FireSky', 'http://store.steampowered.com/search/?developer=FireSky'),
('Fish Factory Games', 'http://store.steampowered.com/search/?developer=Fish%20Factory%20Games'),
('Fishcow Studio', 'http://store.steampowered.com/search/?developer=Fishcow%20Studio'),
('Fishlabs Entertainment GmbH', 'http://store.steampowered.com/search/?developer=Fishlabs%20Entertainment%20GmbH'),
('FIX Korea', 'http://store.steampowered.com/search/?developer=FIX%20Korea'),
('Flashcube Studios', 'http://store.steampowered.com/search/?developer=Flashcube%20Studios'),
('Flat Software', 'http://store.steampowered.com/search/?developer=Flat%20Software'),
('Flippfly LLC', 'http://store.steampowered.com/search/?developer=Flippfly%20LLC'),
('Flying Lab Software', 'http://store.steampowered.com/search/?developer=Flying%20Lab%20Software'),
('Flying Wild Hog', 'http://store.steampowered.com/search/?developer=Flying%20Wild%20Hog'),
('Flyleap Studios Pty. Ltd.', 'http://store.steampowered.com/search/?developer=Flyleap%20Studios%20Pty.%20Ltd.'),
('Focus Home Interactive', 'http://store.steampowered.com/search/?developer=Focus%20Home%20Interactive'),
('Forever Entertainment S. A.', 'http://store.steampowered.com/search/?developer=Forever%20Entertainment%20S.%20A.'),
('Fortress Forever Team', 'http://store.steampowered.com/search/?developer=Fortress%20Forever%20Team'),
('Fragment Production Ltd', 'http://store.steampowered.com/search/?developer=Fragment%20Production%20Ltd'),
('Francisco Téllez de Meneses', 'http://store.steampowered.com/search/?developer=Francisco%20T%C3%A9llez%20de%20Meneses'),
('FreakZone Games', 'http://store.steampowered.com/search/?developer=FreakZone%20Games'),
('Free Radical Design', 'http://store.steampowered.com/search/?developer=Free%20Radical%20Design'),
('Freebird Games', 'http://store.steampowered.com/search/?developer=Freebird%20Games'),
('Freedom Factory', 'http://store.steampowered.com/search/?developer=Freedom%20Factory'),
('Freegamer', 'http://store.steampowered.com/search/?developer=Freegamer'),
('Freeze Tag Inc.', 'http://store.steampowered.com/search/?developer=Freeze%20Tag%20Inc.'),
('Frictional Games', 'http://store.steampowered.com/search/?developer=Frictional%20Games'),
('Frima', 'http://store.steampowered.com/search/?developer=Frima'),
('Frima Studio', 'http://store.steampowered.com/search/?developer=Frima%20Studio'),
('Frog City Software', 'http://store.steampowered.com/search/?developer=Frog%20City%20Software'),
('Frogames', 'http://store.steampowered.com/search/?developer=Frogames'),
('Frogwares', 'http://store.steampowered.com/search/?developer=Frogwares'),
('FromSoftware', 'http://store.steampowered.com/search/?developer=FromSoftware'),
('Frontier', 'http://store.steampowered.com/search/?developer=Frontier'),
('Frontline Force Team', 'http://store.steampowered.com/search/?developer=Frontline%20Force%20Team'),
('Frozenbyte', 'http://store.steampowered.com/search/?developer=Frozenbyte'),
('Fuel Entertainment', 'http://store.steampowered.com/search/?developer=Fuel%20Entertainment'),
('Full Control / WIT Entertainment', 'http://store.steampowered.com/search/?developer=Full%20Control%20%2F%20WIT%20Entertainment'),
('Full Control Studios', 'http://store.steampowered.com/search/?developer=Full%20Control%20Studios'),
('FullPowerSideAttack.com', 'http://store.steampowered.com/search/?developer=FullPowerSideAttack.com'),
('Fun Labs', 'http://store.steampowered.com/search/?developer=Fun%20Labs'),
('Funcom', 'http://store.steampowered.com/search/?developer=Funcom'),
('Funkitron', 'http://store.steampowered.com/search/?developer=Funkitron'),
('Future Studios', 'http://store.steampowered.com/search/?developer=Future%20Studios'),
('Futuremark', 'http://store.steampowered.com/search/?developer=Futuremark'),
('Futuremark Games Studio', 'http://store.steampowered.com/search/?developer=Futuremark%20Games%20Studio'),
('FuturLab', 'http://store.steampowered.com/search/?developer=FuturLab'),
('G-Boot Games', 'http://store.steampowered.com/search/?developer=G-Boot%20Games'),
('G-Trax', 'http://store.steampowered.com/search/?developer=G-Trax'),
('G-Trax Simulation', 'http://store.steampowered.com/search/?developer=G-Trax%20Simulation'),
('G-TraX Simulations', 'http://store.steampowered.com/search/?developer=G-TraX%20Simulations'),
('G3 Community Patch Team', 'http://store.steampowered.com/search/?developer=G3%20Community%20Patch%20Team'),
('G5 Entertainment', 'http://store.steampowered.com/search/?developer=G5%20Entertainment'),
('Gabriel Entertainment', 'http://store.steampowered.com/search/?developer=Gabriel%20Entertainment'),
('Gaijin Entertainment', 'http://store.steampowered.com/search/?developer=Gaijin%20Entertainment'),
('Gaijin Entertainment Corporation', 'http://store.steampowered.com/search/?developer=Gaijin%20Entertainment%20Corporation'),
('Gaijin Games', 'http://store.steampowered.com/search/?developer=Gaijin%20Games'),
('Galactic Cafe', 'http://store.steampowered.com/search/?developer=Galactic%20Cafe'),
('Game Distillery s.r.o.', 'http://store.steampowered.com/search/?developer=Game%20Distillery%20s.r.o.'),
('Gamebryo', 'http://store.steampowered.com/search/?developer=Gamebryo'),
('Gamepot Inc', 'http://store.steampowered.com/search/?developer=Gamepot%20Inc%20'),
('Gamerizon', 'http://store.steampowered.com/search/?developer=Gamerizon'),
('Games Distillery s.r.o.', 'http://store.steampowered.com/search/?developer=Games%20Distillery%20s.r.o.'),
('Games Faction', 'http://store.steampowered.com/search/?developer=Games%20Faction'),
('Games Farm', 'http://store.steampowered.com/search/?developer=Games%20Farm'),
('Games Farm s.r.o.', 'http://store.steampowered.com/search/?developer=Games%20Farm%20s.r.o.'),
('Games Foundry', 'http://store.steampowered.com/search/?developer=Games%20Foundry'),
('Gaming Minds', 'http://store.steampowered.com/search/?developer=Gaming%20Minds'),
('Gaming Minds Studios', 'http://store.steampowered.com/search/?developer=Gaming%20Minds%20Studios'),
('Garry', 'http://store.steampowered.com/search/?developer=Garry'),
('Gas Powered Games', 'http://store.steampowered.com/search/?developer=Gas%20Powered%20Games'),
('Gaslamp Games, Inc.', 'http://store.steampowered.com/search/?developer=Gaslamp%20Games%2C%20Inc.'),
('Gazillion Entertainment', 'http://store.steampowered.com/search/?developer=Gazillion%20Entertainment'),
('Gearbox Software', 'http://store.steampowered.com/search/?developer=Gearbox%20Software'),
('Geeta Games', 'http://store.steampowered.com/search/?developer=Geeta%20Games'),
('General Arcade', 'http://store.steampowered.com/search/?developer=General%20Arcade'),
('Geniaware Srl', 'http://store.steampowered.com/search/?developer=Geniaware%20Srl'),
('Geoff Keighley', 'http://store.steampowered.com/search/?developer=Geoff%20Keighley'),
('German Railroads', 'http://store.steampowered.com/search/?developer=German%20Railroads'),
('GFI Russia', 'http://store.steampowered.com/search/?developer=GFI%20Russia'),
('Ghostlight', 'http://store.steampowered.com/search/?developer=Ghostlight'),
('Giant Army', 'http://store.steampowered.com/search/?developer=Giant%20Army'),
('Giants Software', 'http://store.steampowered.com/search/?developer=Giants%20Software'),
('GlyphX Games', 'http://store.steampowered.com/search/?developer=GlyphX%20Games'),
('Gogii', 'http://store.steampowered.com/search/?developer=Gogii'),
('Gogii Games', 'http://store.steampowered.com/search/?developer=Gogii%20Games'),
('Gogiii', 'http://store.steampowered.com/search/?developer=Gogiii'),
('Going Loud Studios', 'http://store.steampowered.com/search/?developer=Going%20Loud%20Studios'),
('Goldhawk Interactive', 'http://store.steampowered.com/search/?developer=Goldhawk%20Interactive'),
('Golgoth Studio', 'http://store.steampowered.com/search/?developer=Golgoth%20Studio'),
('GRAOUMF', 'http://store.steampowered.com/search/?developer=GRAOUMF'),
('Gravity Interactive', 'http://store.steampowered.com/search/?developer=Gravity%20Interactive'),
('Gravity, Inc.', 'http://store.steampowered.com/search/?developer=Gravity%2C%20Inc.'),
('Gray Matter Studios', 'http://store.steampowered.com/search/?developer=Gray%20Matter%20Studios'),
('Greenheart Games', 'http://store.steampowered.com/search/?developer=Greenheart%20Games'),
('GrendelGames', 'http://store.steampowered.com/search/?developer=GrendelGames'),
('GRIN', 'http://store.steampowered.com/search/?developer=GRIN'),
('Grinding Gear Games', 'http://store.steampowered.com/search/?developer=Grinding%20Gear%20Games'),
('GSC Game World', 'http://store.steampowered.com/search/?developer=GSC%20Game%20World'),
('Gunnar Games, Inc.', 'http://store.steampowered.com/search/?developer=Gunnar%20Games%2C%20Inc.'),
('Haemimont Games', 'http://store.steampowered.com/search/?developer=Haemimont%20Games'),
('Haggard Games', 'http://store.steampowered.com/search/?developer=Haggard%20Games'),
('Halycon Media GmbH & Co. KG', 'http://store.steampowered.com/search/?developer=Halycon%20Media%20GmbH%20%26%20Co.%20KG'),
('Hammerpoint Interactive', 'http://store.steampowered.com/search/?developer=Hammerpoint%20Interactive'),
('Hanako Games', 'http://store.steampowered.com/search/?developer=Hanako%20Games'),
('Handyman Studios', 'http://store.steampowered.com/search/?developer=Handyman%20Studios'),
('Harebrained Schemes', 'http://store.steampowered.com/search/?developer=Harebrained%20Schemes'),
('Harvester Games', 'http://store.steampowered.com/search/?developer=Harvester%20Games');
INSERT IGNORE INTO developers (name, website) VALUES
('Hashbang Games', 'http://store.steampowered.com/search/?developer=Hashbang%20Games'),
('Hassey Enterprises, Inc.', 'http://store.steampowered.com/search/?developer=Hassey%20Enterprises%2C%20Inc.'),
('Hazardous Software Inc.', 'http://store.steampowered.com/search/?developer=Hazardous%20Software%20Inc.'),
('Headfirst Productions', 'http://store.steampowered.com/search/?developer=Headfirst%20Productions'),
('Headup Games', 'http://store.steampowered.com/search/?developer=Headup%20Games'),
('Headup Games / Crenetic', 'http://store.steampowered.com/search/?developer=Headup%20Games%20%2F%20Crenetic'),
('Heatwave Interactive', 'http://store.steampowered.com/search/?developer=Heatwave%20Interactive'),
('Heavy Iron Studios', 'http://store.steampowered.com/search/?developer=Heavy%20Iron%20Studios'),
('Hello Games', 'http://store.steampowered.com/search/?developer=Hello%20Games'),
('Hemisphere Games', 'http://store.steampowered.com/search/?developer=Hemisphere%20Games'),
('Her Interactive', 'http://store.steampowered.com/search/?developer=Her%20Interactive'),
('Her Interactive, Inc.', 'http://store.steampowered.com/search/?developer=Her%20Interactive%2C%20Inc.'),
('Hermitworks Entertainment', 'http://store.steampowered.com/search/?developer=Hermitworks%20Entertainment%20'),
('Hi-Rez Studios', 'http://store.steampowered.com/search/?developer=Hi-Rez%20Studios'),
('Hidden Path Entertainment', 'http://store.steampowered.com/search/?developer=Hidden%20Path%20Entertainment'),
('Hidden Path Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Hidden%20Path%20Entertainment%2C%20Inc.'),
('Hidden Valley', 'http://store.steampowered.com/search/?developer=Hidden%20Valley'),
('Hidden: Source Team', 'http://store.steampowered.com/search/?developer=Hidden%3A%20Source%20Team'),
('High Moon Studios', 'http://store.steampowered.com/search/?developer=High%20Moon%20Studios'),
('High Voltage Software', 'http://store.steampowered.com/search/?developer=High%20Voltage%20Software'),
('Hip Soft', 'http://store.steampowered.com/search/?developer=Hip%20Soft'),
('Hitbox Team', 'http://store.steampowered.com/search/?developer=Hitbox%20Team'),
('Hitcents', 'http://store.steampowered.com/search/?developer=Hitcents'),
('HL2:CTF Team', 'http://store.steampowered.com/search/?developer=HL2%3ACTF%20Team'),
('Homegrown Games', 'http://store.steampowered.com/search/?developer=Homegrown%20Games'),
('Honeyslug', 'http://store.steampowered.com/search/?developer=Honeyslug'),
('Hothead Games', 'http://store.steampowered.com/search/?developer=Hothead%20Games'),
('Human Head Studios', 'http://store.steampowered.com/search/?developer=Human%20Head%20Studios'),
('Humanhead Studios', 'http://store.steampowered.com/search/?developer=Humanhead%20Studios'),
('Humble Hearts LLC', 'http://store.steampowered.com/search/?developer=Humble%20Hearts%20LLC'),
('Hydravision Entertainment', 'http://store.steampowered.com/search/?developer=Hydravision%20Entertainment'),
('HyperSloth', 'http://store.steampowered.com/search/?developer=HyperSloth'),
('I Sioux Game Productions B.V.', 'http://store.steampowered.com/search/?developer=I%20Sioux%20Game%20Productions%20B.V.'),
('I-deal Games', 'http://store.steampowered.com/search/?developer=I-deal%20Games'),
('I-Illusions', 'http://store.steampowered.com/search/?developer=I-Illusions'),
('I.O.S. Team', 'http://store.steampowered.com/search/?developer=I.O.S.%20Team'),
('Ian Campbell', 'http://store.steampowered.com/search/?developer=Ian%20Campbell'),
('Icarus Studios, Inc.', 'http://store.steampowered.com/search/?developer=Icarus%20Studios%2C%20Inc.'),
('Ice-pick Lodge', 'http://store.steampowered.com/search/?developer=Ice-pick%20Lodge'),
('Icehole Games', 'http://store.steampowered.com/search/?developer=Icehole%20Games'),
('id Software', 'http://store.steampowered.com/search/?developer=id%20Software'),
('Ideas Pad', 'http://store.steampowered.com/search/?developer=Ideas%20Pad'),
('Illfonic', 'http://store.steampowered.com/search/?developer=Illfonic'),
('Illusion Softworks', 'http://store.steampowered.com/search/?developer=Illusion%20Softworks'),
('Illwinter Game Design', 'http://store.steampowered.com/search/?developer=Illwinter%20Game%20Design'),
('Image&Form', 'http://store.steampowered.com/search/?developer=Image%26amp%3BForm'),
('ImagineEngline', 'http://store.steampowered.com/search/?developer=ImagineEngline'),
('Imba Entertainment', 'http://store.steampowered.com/search/?developer=Imba%20Entertainment'),
('Impromptu Games', 'http://store.steampowered.com/search/?developer=Impromptu%20Games'),
('Incinerator Studios', 'http://store.steampowered.com/search/?developer=Incinerator%20Studios'),
('increpare games', 'http://store.steampowered.com/search/?developer=increpare%20games'),
('Independent Programmist Group', 'http://store.steampowered.com/search/?developer=Independent%20Programmist%20Group'),
('Indie Stone Studios', 'http://store.steampowered.com/search/?developer=Indie%20Stone%20Studios'),
('Infinite Interactive', 'http://store.steampowered.com/search/?developer=Infinite%20Interactive'),
('Infinite Monkeys', 'http://store.steampowered.com/search/?developer=Infinite%20Monkeys'),
('Infinity Ward', 'http://store.steampowered.com/search/?developer=Infinity%20Ward'),
('inner seas', 'http://store.steampowered.com/search/?developer=inner%20seas'),
('InnoGlow', 'http://store.steampowered.com/search/?developer=InnoGlow'),
('Ino-Co', 'http://store.steampowered.com/search/?developer=Ino-Co'),
('Ino-Co Plus', 'http://store.steampowered.com/search/?developer=Ino-Co%20Plus'),
('InoCo', 'http://store.steampowered.com/search/?developer=InoCo'),
('Insects Infestation Team', 'http://store.steampowered.com/search/?developer=Insects%20Infestation%20Team'),
('Insurgency Team', 'http://store.steampowered.com/search/?developer=Insurgency%20Team'),
('Interceptor Entertainment', 'http://store.steampowered.com/search/?developer=Interceptor%20Entertainment'),
('Interdimensional Games Inc', 'http://store.steampowered.com/search/?developer=Interdimensional%20Games%20Inc'),
('Interplay Inc.', 'http://store.steampowered.com/search/?developer=Interplay%20Inc.'),
('InterWave Studios', 'http://store.steampowered.com/search/?developer=InterWave%20Studios'),
('Intoxicate Studios', 'http://store.steampowered.com/search/?developer=Intoxicate%20Studios'),
('Introversion', 'http://store.steampowered.com/search/?developer=Introversion'),
('Introversion Software', 'http://store.steampowered.com/search/?developer=Introversion%20Software'),
('Invent4 Entertainment', 'http://store.steampowered.com/search/?developer=Invent4%20Entertainment'),
('Inventive Dingo', 'http://store.steampowered.com/search/?developer=Inventive%20Dingo'),
('inXile Entertainment', 'http://store.steampowered.com/search/?developer=inXile%20Entertainment'),
('inXile Entertainment, inc.', 'http://store.steampowered.com/search/?developer=inXile%20Entertainment%2C%20inc.'),
('IO Interactive', 'http://store.steampowered.com/search/?developer=IO%20Interactive'),
('Iocaine Studios', 'http://store.steampowered.com/search/?developer=Iocaine%20Studios'),
('Ion Storm', 'http://store.steampowered.com/search/?developer=Ion%20Storm'),
('IonFX', 'http://store.steampowered.com/search/?developer=IonFX'),
('IPACS', 'http://store.steampowered.com/search/?developer=IPACS'),
('iPi Soft', 'http://store.steampowered.com/search/?developer=iPi%20Soft%20'),
('iQ212', 'http://store.steampowered.com/search/?developer=iQ212'),
('Iridium Studios', 'http://store.steampowered.com/search/?developer=Iridium%20Studios'),
('Iron Galaxy Studios', 'http://store.steampowered.com/search/?developer=Iron%20Galaxy%20Studios'),
('Iron Horse House', 'http://store.steampowered.com/search/?developer=Iron%20Horse%20House'),
('Iron Lore Entertainment', 'http://store.steampowered.com/search/?developer=Iron%20Lore%20Entertainment'),
('Iron Tower Studio', 'http://store.steampowered.com/search/?developer=Iron%20Tower%20Studio'),
('Ironclad Games', 'http://store.steampowered.com/search/?developer=Ironclad%20Games'),
('Irrational Games', 'http://store.steampowered.com/search/?developer=Irrational%20Games'),
('ISOTX', 'http://store.steampowered.com/search/?developer=ISOTX'),
('iWin', 'http://store.steampowered.com/search/?developer=iWin'),
('Jagex Limited', 'http://store.steampowered.com/search/?developer=Jagex%20Limited'),
('Jason Rohrer', 'http://store.steampowered.com/search/?developer=Jason%20Rohrer'),
('Jasper Byrne', 'http://store.steampowered.com/search/?developer=Jasper%20Byrne'),
('JC2-MP Team', 'http://store.steampowered.com/search/?developer=JC2-MP%20Team'),
('Jellyvision', 'http://store.steampowered.com/search/?developer=Jellyvision'),
('Jet Set Games', 'http://store.steampowered.com/search/?developer=Jet%20Set%20Games'),
('Jigxor', 'http://store.steampowered.com/search/?developer=Jigxor'),
('Jim Guthrie', 'http://store.steampowered.com/search/?developer=Jim%20Guthrie'),
('Joakim Sandberg', 'http://store.steampowered.com/search/?developer=Joakim%20Sandberg'),
('Joju Games', 'http://store.steampowered.com/search/?developer=Joju%20Games'),
('Joshua Neurnberger', 'http://store.steampowered.com/search/?developer=Joshua%20Neurnberger'),
('Joshyy', 'http://store.steampowered.com/search/?developer=Joshyy'),
('JoWooD Entertainment, DreamCatcher', 'http://store.steampowered.com/search/?developer=JoWooD%20Entertainment%2C%20DreamCatcher'),
('JoWooD Vienna', 'http://store.steampowered.com/search/?developer=JoWooD%20Vienna'),
('Juice Games', 'http://store.steampowered.com/search/?developer=Juice%20Games'),
('Just Trains', 'http://store.steampowered.com/search/?developer=Just%20Trains'),
('Kaos Studios', 'http://store.steampowered.com/search/?developer=Kaos%20Studios'),
('Katauri Interactive', 'http://store.steampowered.com/search/?developer=Katauri%20Interactive'),
('KatGames', 'http://store.steampowered.com/search/?developer=KatGames'),
('KDV Games', 'http://store.steampowered.com/search/?developer=KDV%20Games'),
('Keen Software House', 'http://store.steampowered.com/search/?developer=Keen%20Software%20House'),
('Keith Ross', 'http://store.steampowered.com/search/?developer=Keith%20Ross'),
('Kerberos Productions', 'http://store.steampowered.com/search/?developer=Kerberos%20Productions'),
('Kerberos Productions Inc.', 'http://store.steampowered.com/search/?developer=Kerberos%20Productions%20Inc.'),
('Kerberos Studios', 'http://store.steampowered.com/search/?developer=Kerberos%20Studios'),
('Kheops Studio', 'http://store.steampowered.com/search/?developer=Kheops%20Studio'),
('Killhouse Games', 'http://store.steampowered.com/search/?developer=Killhouse%20Games'),
('Killspace Entertainment', 'http://store.steampowered.com/search/?developer=Killspace%20Entertainment'),
('KING Art', 'http://store.steampowered.com/search/?developer=KING%20Art'),
('Kiz Studios', 'http://store.steampowered.com/search/?developer=Kiz%20Studios'),
('Klei Entertainment', 'http://store.steampowered.com/search/?developer=Klei%20Entertainment'),
('Klei Entertainment Inc.', 'http://store.steampowered.com/search/?developer=Klei%20Entertainment%20Inc.'),
('Kloonigames', 'http://store.steampowered.com/search/?developer=Kloonigames'),
('Koboldgames', 'http://store.steampowered.com/search/?developer=Koboldgames'),
('KOG', 'http://store.steampowered.com/search/?developer=KOG'),
('Kokakiki', 'http://store.steampowered.com/search/?developer=Kokakiki'),
('Konami Digital Entertainment Co., Ltd.', 'http://store.steampowered.com/search/?developer=Konami%20Digital%20Entertainment%20Co.%2C%20Ltd.'),
('Konstantin Koshutin', 'http://store.steampowered.com/search/?developer=Konstantin%20Koshutin'),
('Kot in Action Creative Artel', 'http://store.steampowered.com/search/?developer=Kot%20in%20Action%20Creative%20Artel'),
('KranX Productions', 'http://store.steampowered.com/search/?developer=KranX%20Productions'),
('Krome Studios', 'http://store.steampowered.com/search/?developer=Krome%20Studios'),
('Krystian Majewski', 'http://store.steampowered.com/search/?developer=Krystian%20Majewski'),
('KTX Software', 'http://store.steampowered.com/search/?developer=KTX%20Software'),
('Kudosoft', 'http://store.steampowered.com/search/?developer=Kudosoft'),
('Kukouri', 'http://store.steampowered.com/search/?developer=Kukouri'),
('Kuno Interactive', 'http://store.steampowered.com/search/?developer=Kuno%20Interactive'),
('Kunos Simulazioni', 'http://store.steampowered.com/search/?developer=Kunos%20Simulazioni'),
('Kyle Pulver', 'http://store.steampowered.com/search/?developer=Kyle%20Pulver'),
('Kylotonn Entertainment', 'http://store.steampowered.com/search/?developer=Kylotonn%20Entertainment'),
('L3O Interactive', 'http://store.steampowered.com/search/?developer=L3O%20Interactive'),
('Lab Zero Games', 'http://store.steampowered.com/search/?developer=Lab%20Zero%20Games'),
('Lanclan Development', 'http://store.steampowered.com/search/?developer=Lanclan%20Development'),
('Larian Studios', 'http://store.steampowered.com/search/?developer=Larian%20Studios'),
('Last Day of Work', 'http://store.steampowered.com/search/?developer=Last%20Day%20of%20Work'),
('Lawrence Russell', 'http://store.steampowered.com/search/?developer=Lawrence%20Russell'),
('Layernet', 'http://store.steampowered.com/search/?developer=Layernet'),
('Lazy 8 Studios', 'http://store.steampowered.com/search/?developer=Lazy%208%20Studios'),
('Legacy Interactive', 'http://store.steampowered.com/search/?developer=Legacy%20Interactive'),
('Legendo Entertainment AB', 'http://store.steampowered.com/search/?developer=Legendo%20Entertainment%20AB'),
('Leon-Brothers', 'http://store.steampowered.com/search/?developer=Leon-Brothers'),
('Lesta Studio', 'http://store.steampowered.com/search/?developer=Lesta%20Studio'),
('Lesta Studios Inc', 'http://store.steampowered.com/search/?developer=Lesta%20Studios%20Inc'),
('Level Up Labs, LLC', 'http://store.steampowered.com/search/?developer=Level%20Up%20Labs%2C%20LLC'),
('Limbic Entertainment GmbH', 'http://store.steampowered.com/search/?developer=Limbic%20Entertainment%20GmbH'),
('Limbic Entertainment GmhH', 'http://store.steampowered.com/search/?developer=Limbic%20Entertainment%20GmhH'),
('Linden Lab', 'http://store.steampowered.com/search/?developer=Linden%20Lab'),
('Linked Dimensions', 'http://store.steampowered.com/search/?developer=Linked%20Dimensions'),
('Linksolutions Ltd.', 'http://store.steampowered.com/search/?developer=Linksolutions%20Ltd.'),
('Lionhead Studios', 'http://store.steampowered.com/search/?developer=Lionhead%20Studios'),
('Liquid Entertainment', 'http://store.steampowered.com/search/?developer=Liquid%20Entertainment'),
('Little Green Man Games', 'http://store.steampowered.com/search/?developer=Little%20Green%20Man%20Games'),
('Little Orbit', 'https://store.steampowered.com/search/?developer=Little%20Orbit'),
('Lively Ivy', 'http://store.steampowered.com/search/?developer=Lively%20Ivy'),
('Lizsoft', 'http://store.steampowered.com/search/?developer=Lizsoft'),
('Llamasoft LTD', 'http://store.steampowered.com/search/?developer=Llamasoft%20LTD'),
('Lo-Fi Games', 'http://store.steampowered.com/search/?developer=Lo-Fi%20Games'),
('Logic Artists', 'http://store.steampowered.com/search/?developer=Logic%20Artists'),
('Longbow Games', 'http://store.steampowered.com/search/?developer=Longbow%20Games'),
('Longtail Studios', 'http://store.steampowered.com/search/?developer=Longtail%20Studios'),
('Looking Glass Studios', 'http://store.steampowered.com/search/?developer=Looking%20Glass%20Studios'),
('Luc Bernard', 'http://store.steampowered.com/search/?developer=Luc%20Bernard'),
('Luc Bernard & SilverSphereStudios', 'http://store.steampowered.com/search/?developer=Luc%20Bernard%20%26%20SilverSphereStudios'),
('Lucas Pope and Keiko Ishizaka', 'http://store.steampowered.com/search/?developer=Lucas%20Pope%20and%20Keiko%20Ishizaka'),
('LucasArts', 'http://store.steampowered.com/search/?developer=LucasArts'),
('Lucky Frame', 'http://store.steampowered.com/search/?developer=Lucky%20Frame'),
('Ludochip', 'http://store.steampowered.com/search/?developer=Ludochip'),
('LudoCraft Ltd.', 'http://store.steampowered.com/search/?developer=LudoCraft%20Ltd.'),
('Ludosity', 'http://store.steampowered.com/search/?developer=Ludosity'),
('Ludosity Interactive', 'http://store.steampowered.com/search/?developer=Ludosity%20Interactive'),
('Lukewarm Media', 'http://store.steampowered.com/search/?developer=Lukewarm%20Media'),
('Luma Arcade', 'http://store.steampowered.com/search/?developer=Luma%20Arcade'),
('Lunar Giant', 'http://store.steampowered.com/search/?developer=Lunar%20Giant'),
('M2H', 'http://store.steampowered.com/search/?developer=M2H'),
('Mad Orange', 'http://store.steampowered.com/search/?developer=Mad%20Orange'),
('Mad Vulture Games', 'http://store.steampowered.com/search/?developer=Mad%20Vulture%20Games'),
('MadMan Theory Games', 'http://store.steampowered.com/search/?developer=MadMan%20Theory%20Games'),
('MadMinuteGames', 'http://store.steampowered.com/search/?developer=MadMinuteGames'),
('Magic Wand', 'http://store.steampowered.com/search/?developer=Magic%20Wand'),
('Magical Time Bean', 'http://store.steampowered.com/search/?developer=Magical%20Time%20Bean'),
('MAGIX Software GmbH', 'http://store.steampowered.com/search/?developer=MAGIX%20Software%20GmbH'),
('Makivision Games', 'http://store.steampowered.com/search/?developer=Makivision%20Games'),
('Malfador Machinations', 'http://store.steampowered.com/search/?developer=Malfador%20Machinations'),
('Mando productions', 'http://store.steampowered.com/search/?developer=Mando%20productions'),
('Manic Game Studios', 'http://store.steampowered.com/search/?developer=Manic%20Game%20Studios'),
('March Entertainment', 'http://store.steampowered.com/search/?developer=March%20Entertainment'),
('Mark Healey', 'http://store.steampowered.com/search/?developer=Mark%20Healey'),
('Martin Ivanov', 'http://store.steampowered.com/search/?developer=Martin%20Ivanov'),
('Mascot Entertainment', 'http://store.steampowered.com/search/?developer=Mascot%20Entertainment'),
('Massive Entertainment', 'http://store.steampowered.com/search/?developer=Massive%20Entertainment'),
('Master Creating', 'http://store.steampowered.com/search/?developer=Master%20Creating');
INSERT IGNORE INTO developers (name, website) VALUES
('Maxis™', 'http://store.steampowered.com/search/?developer=Maxis%E2%84%A2'),
('Med-Art', 'http://store.steampowered.com/search/?developer=Med-Art'),
('Mediatonic', 'http://store.steampowered.com/search/?developer=Mediatonic'),
('Megadev', 'http://store.steampowered.com/search/?developer=Megadev'),
('Memetic Games', 'http://store.steampowered.com/search/?developer=Memetic%20Games'),
('Mercenary Technologies', 'http://store.steampowered.com/search/?developer=Mercenary%20Technologies'),
('Mercury Steam', 'http://store.steampowered.com/search/?developer=Mercury%20Steam'),
('MercurySteam - Climax Studios', 'http://store.steampowered.com/search/?developer=MercurySteam%20-%20Climax%20Studios'),
('Meridian4', 'http://store.steampowered.com/search/?developer=Meridian4'),
('Merscom', 'http://store.steampowered.com/search/?developer=Merscom'),
('Meshtools', 'http://store.steampowered.com/search/?developer=Meshtools'),
('Metamorf', 'http://store.steampowered.com/search/?developer=Metamorf'),
('Methid Solutions', 'http://store.steampowered.com/search/?developer=Methid%20Solutions'),
('Metropolis Software', 'http://store.steampowered.com/search/?developer=Metropolis%20Software'),
('Michael Todd Games', 'http://store.steampowered.com/search/?developer=Michael%20Todd%20Games'),
('MicroProse Software, Inc', 'http://store.steampowered.com/search/?developer=MicroProse%20Software%2C%20Inc'),
('Microsoft Game Studios', 'http://store.steampowered.com/search/?developer=Microsoft%20Game%20Studios'),
('Microsoft Studios', 'http://store.steampowered.com/search/?developer=Microsoft%20Studios'),
('Midway Newcastle', 'http://store.steampowered.com/search/?developer=Midway%20Newcastle'),
('mif2000', 'http://store.steampowered.com/search/?developer=mif2000'),
('Might and Delight', 'http://store.steampowered.com/search/?developer=Might%20and%20Delight'),
('Mighty Rocket Studio', 'http://store.steampowered.com/search/?developer=Mighty%20Rocket%20Studio'),
('Mike Bithell', 'http://store.steampowered.com/search/?developer=Mike%20Bithell'),
('Milestone', 'http://store.steampowered.com/search/?developer=Milestone'),
('Milestone S.r.l.', 'http://store.steampowered.com/search/?developer=Milestone%20S.r.l.'),
('Mind Over Matter Studios', 'http://store.steampowered.com/search/?developer=Mind%20Over%20Matter%20Studios'),
('Mindstorm Studios', 'http://store.steampowered.com/search/?developer=Mindstorm%20Studios'),
('Mindware Studios', 'http://store.steampowered.com/search/?developer=Mindware%20Studios'),
('Mine Loader Software Co., Ltd.', 'http://store.steampowered.com/search/?developer=Mine%20Loader%20Software%20Co.%2C%20Ltd.'),
('MinMax Games Ltd.', 'http://store.steampowered.com/search/?developer=MinMax%20Games%20Ltd.'),
('Minor Key Games', 'http://store.steampowered.com/search/?developer=Minor%20Key%20Games'),
('Minority Media Inc.', 'http://store.steampowered.com/search/?developer=Minority%20Media%20Inc.'),
('Misfits Attic', 'http://store.steampowered.com/search/?developer=Misfits%20Attic'),
('Mithis Games', 'http://store.steampowered.com/search/?developer=Mithis%20Games'),
('Mixamo', 'http://store.steampowered.com/search/?developer=Mixamo'),
('Mixed In Key', 'http://store.steampowered.com/search/?developer=Mixed%20In%20Key'),
('Mode 7', 'http://store.steampowered.com/search/?developer=Mode%207'),
('Modern Dream', 'http://store.steampowered.com/search/?developer=Modern%20Dream'),
('Momentum Digital Media Technologies', 'http://store.steampowered.com/search/?developer=Momentum%20Digital%20Media%20Technologies'),
('Mommy''s Best Games', 'http://store.steampowered.com/search/?developer=Mommy%27s%20Best%20Games'),
('Mondoproduction', 'http://store.steampowered.com/search/?developer=Mondoproduction'),
('Monochrome LLC', 'http://store.steampowered.com/search/?developer=Monochrome%20LLC'),
('Monolith', 'http://store.steampowered.com/search/?developer=Monolith'),
('Monolith Productions', 'http://store.steampowered.com/search/?developer=Monolith%20Productions'),
('Monolith Productions, Inc.', 'http://store.steampowered.com/search/?developer=Monolith%20Productions%2C%20Inc.%20'),
('Monte Cristo', 'http://store.steampowered.com/search/?developer=Monte%20Cristo'),
('Moonpod', 'http://store.steampowered.com/search/?developer=Moonpod'),
('Most Wanted Entertainment', 'http://store.steampowered.com/search/?developer=Most%20Wanted%20Entertainment'),
('Mountain Sheep Inc.', 'http://store.steampowered.com/search/?developer=Mountain%20Sheep%20Inc.%20'),
('Mousechief', 'http://store.steampowered.com/search/?developer=Mousechief'),
('Mousechief Co.', 'http://store.steampowered.com/search/?developer=Mousechief%20Co.'),
('MR-Software GbR', 'http://store.steampowered.com/search/?developer=MR-Software%20GbR'),
('MumboJumbo', 'http://store.steampowered.com/search/?developer=MumboJumbo'),
('MumboJumbo, LLC', 'http://store.steampowered.com/search/?developer=MumboJumbo%2C%20LLC'),
('Murudai', 'http://store.steampowered.com/search/?developer=Murudai'),
('Muse Games', 'http://store.steampowered.com/search/?developer=Muse%20Games'),
('Muzzy Lane', 'http://store.steampowered.com/search/?developer=Muzzy%20Lane'),
('Muzzy Lane Software', 'http://store.steampowered.com/search/?developer=Muzzy%20Lane%20Software'),
('Mystic Box', 'http://store.steampowered.com/search/?developer=Mystic%20Box'),
('Mythic Entertainment', 'http://store.steampowered.com/search/?developer=Mythic%20Entertainment'),
('N3V Games', 'http://store.steampowered.com/search/?developer=N3V%20Games'),
('Nadeo', 'http://store.steampowered.com/search/?developer=Nadeo'),
('Naked Sky Entertainment', 'http://store.steampowered.com/search/?developer=Naked%20Sky%20Entertainment'),
('Namco', 'http://store.steampowered.com/search/?developer=Namco'),
('Namco Bandai Games', 'http://store.steampowered.com/search/?developer=Namco%20Bandai%20Games'),
('NCsoft Team Lineage II', 'http://store.steampowered.com/search/?developer=NCsoft%20Team%20Lineage%20II'),
('NCsoft® Corporation (E&G)', 'http://store.steampowered.com/search/?developer=NCsoft%C2%AE%20Corporation%20%28E%26G%29'),
('NDoors', 'http://store.steampowered.com/search/?developer=NDoors'),
('Near Enough Games', 'http://store.steampowered.com/search/?developer=Near%20Enough%20Games'),
('Neko Entertainment', 'http://store.steampowered.com/search/?developer=Neko%20Entertainment'),
('Nemesys Games', 'http://store.steampowered.com/search/?developer=Nemesys%20Games'),
('Nemesys Team Studio', 'http://store.steampowered.com/search/?developer=Nemesys%20Team%20Studio'),
('NEOCORE GAMES', 'http://store.steampowered.com/search/?developer=NEOCORE%20GAMES'),
('NeoCoreGames', 'http://store.steampowered.com/search/?developer=NeoCoreGames'),
('Neople', 'http://store.steampowered.com/search/?developer=Neople'),
('Nerve Software', 'http://store.steampowered.com/search/?developer=Nerve%20Software'),
('NetDevil', 'http://store.steampowered.com/search/?developer=NetDevil'),
('NetherRealm Studios', 'http://store.steampowered.com/search/?developer=NetherRealm%20Studios'),
('Nevercenter Ltd. Co.', 'http://store.steampowered.com/search/?developer=Nevercenter%20Ltd.%20Co.'),
('Neversoft', 'http://store.steampowered.com/search/?developer=Neversoft'),
('Nevigo GmbH', 'http://store.steampowered.com/search/?developer=Nevigo%20GmbH'),
('New Star Games', 'http://store.steampowered.com/search/?developer=New%20Star%20Games'),
('New Star Games Ltd', 'http://store.steampowered.com/search/?developer=New%20Star%20Games%20Ltd'),
('New World Interactive', 'http://store.steampowered.com/search/?developer=New%20World%20Interactive'),
('Nexon', 'http://store.steampowered.com/search/?developer=Nexon'),
('NEXON CO., Ltd.', 'http://store.steampowered.com/search/?developer=NEXON%20CO.%2C%20Ltd.'),
('nFusion Interactive', 'http://store.steampowered.com/search/?developer=nFusion%20Interactive'),
('NGD Studios', 'http://store.steampowered.com/search/?developer=NGD%20Studios'),
('Nicalis', 'http://store.steampowered.com/search/?developer=Nicalis'),
('Nicklas Nygren', 'http://store.steampowered.com/search/?developer=Nicklas%20Nygren'),
('Nifflas'' Games', 'http://store.steampowered.com/search/?developer=Nifflas%27%20Games'),
('NIGORO', 'http://store.steampowered.com/search/?developer=NIGORO'),
('Nihon Falcom', 'http://store.steampowered.com/search/?developer=Nihon%20Falcom'),
('Nimblebit', 'http://store.steampowered.com/search/?developer=Nimblebit'),
('Nimbly Games', 'http://store.steampowered.com/search/?developer=Nimbly%20Games'),
('Ninja Theory', 'http://store.steampowered.com/search/?developer=Ninja%20Theory'),
('Nitro Games', 'http://store.steampowered.com/search/?developer=Nitro%20Games'),
('Nival', 'http://store.steampowered.com/search/?developer=Nival'),
('Nival Interactive', 'http://store.steampowered.com/search/?developer=Nival%20Interactive'),
('No More Room in Hell Team', 'http://store.steampowered.com/search/?developer=No%20More%20Room%20in%20Hell%20Team'),
('Nocturnal works', 'http://store.steampowered.com/search/?developer=Nocturnal%20works'),
('Nomad Games Limited', 'http://store.steampowered.com/search/?developer=Nomad%20Games%20Limited'),
('Nordic Games', 'http://store.steampowered.com/search/?developer=Nordic%20Games'),
('North of Earth', 'http://store.steampowered.com/search/?developer=North%20of%20Earth'),
('Noumena Studios', 'http://store.steampowered.com/search/?developer=Noumena%20Studios'),
('Noumenon Games', 'http://store.steampowered.com/search/?developer=Noumenon%20Games'),
('Novacore Studios', 'http://store.steampowered.com/search/?developer=Novacore%20Studios'),
('NovaLogic', 'http://store.steampowered.com/search/?developer=NovaLogic'),
('Noviy Disk', 'http://store.steampowered.com/search/?developer=Noviy%20Disk'),
('NQ Games', 'http://store.steampowered.com/search/?developer=NQ%20Games'),
('Ntreev Soft Co., Ltd.', 'http://store.steampowered.com/search/?developer=Ntreev%20Soft%20Co.%2C%20Ltd.'),
('Ntronium Games', 'http://store.steampowered.com/search/?developer=Ntronium%20Games'),
('Nuclear Vision', NULL),
('Nucleosys', 'http://store.steampowered.com/search/?developer=Nucleosys'),
('Number None', 'http://store.steampowered.com/search/?developer=Number%20None'),
('Oasis Games', 'http://store.steampowered.com/search/?developer=Oasis%20Games'),
('Obsidian Entertainment', 'http://store.steampowered.com/search/?developer=Obsidian%20Entertainment'),
('Octane Games', 'http://store.steampowered.com/search/?developer=Octane%20Games'),
('Oddworld Inhabitants', 'http://store.steampowered.com/search/?developer=Oddworld%20Inhabitants'),
('Okugi Studio', 'http://store.steampowered.com/search/?developer=Okugi%20Studio'),
('Old School Games', 'http://store.steampowered.com/search/?developer=Old%20School%20Games'),
('Olli Harjola, Otto Hantula, Tom Jubert, Carlo Castellano', 'http://store.steampowered.com/search/?developer=Olli%20Harjola%2C%20Otto%20Hantula%2C%20Tom%20Jubert%2C%20Carlo%20Castellano'),
('Online Warmongers Group Inc.', 'http://store.steampowered.com/search/?developer=Online%20Warmongers%20Group%20Inc.'),
('Oovee Entertaiment', 'http://store.steampowered.com/search/?developer=Oovee%20Entertaiment'),
('Oovee Entertainment', 'http://store.steampowered.com/search/?developer=Oovee%20Entertainment'),
('Oovee Simulation', 'http://store.steampowered.com/search/?developer=Oovee%20Simulation'),
('Opus', 'http://store.steampowered.com/search/?developer=Opus%20'),
('Other Ocean Interactive', 'http://store.steampowered.com/search/?developer=Other%20Ocean%20Interactive'),
('Out of the Park Developments', 'http://store.steampowered.com/search/?developer=Out%20of%20the%20Park%20Developments'),
('Outerlight Ltd.', 'http://store.steampowered.com/search/?developer=Outerlight%20Ltd.'),
('Over the Top Games', 'http://store.steampowered.com/search/?developer=Over%20the%20Top%20Games'),
('Overhaul Games', 'http://store.steampowered.com/search/?developer=Overhaul%20Games'),
('OVERKILL - a Starbreeze Studio.', 'http://store.steampowered.com/search/?developer=OVERKILL%20-%20a%20Starbreeze%20Studio.'),
('OVERKILL Software', 'http://store.steampowered.com/search/?developer=OVERKILL%20Software'),
('Owlchemy Labs', 'http://store.steampowered.com/search/?developer=Owlchemy%20Labs'),
('Oxeye Game Studio', 'http://store.steampowered.com/search/?developer=Oxeye%20Game%20Studio'),
('Paleo Entertainment', 'http://store.steampowered.com/search/?developer=Paleo%20Entertainment'),
('Pandemic Studios', 'http://store.steampowered.com/search/?developer=Pandemic%20Studios'),
('Pantera Entertainment', 'http://store.steampowered.com/search/?developer=Pantera%20Entertainment'),
('Paradox', 'http://store.steampowered.com/search/?developer=Paradox'),
('Paradox Development Studio', 'http://store.steampowered.com/search/?developer=Paradox%20Development%20Studio'),
('Paradox Interactive', 'http://store.steampowered.com/search/?developer=Paradox%20Interactive'),
('Paradox North', 'http://store.steampowered.com/search/?developer=Paradox%20North'),
('Paragon Studios™', 'http://store.steampowered.com/search/?developer=Paragon%20Studios%E2%84%A2'),
('Parallax Arts Studio', 'http://store.steampowered.com/search/?developer=Parallax%20Arts%20Studio'),
('Pendulo Studios', 'http://store.steampowered.com/search/?developer=Pendulo%20Studios'),
('People Can Fly', 'http://store.steampowered.com/search/?developer=People%20Can%20Fly'),
('Perfect World Beijing', 'http://store.steampowered.com/search/?developer=Perfect%20World%20Beijing'),
('Perfect World Shanghai', 'http://store.steampowered.com/search/?developer=Perfect%20World%20Shanghai'),
('Perpetual FX Creative', 'http://store.steampowered.com/search/?developer=Perpetual%20FX%20Creative'),
('Peter Brinson and Kurosh ValaNejad', 'http://store.steampowered.com/search/?developer=Peter%20Brinson%20and%20Kurosh%20ValaNejad'),
('Peter Gillam', 'http://store.steampowered.com/search/?developer=Peter%20Gillam'),
('Petroglyph', 'http://store.steampowered.com/search/?developer=Petroglyph'),
('Petroglyph Games', 'http://store.steampowered.com/search/?developer=Petroglyph%20Games'),
('Phenomic', 'http://store.steampowered.com/search/?developer=Phenomic'),
('Phobic Studios', 'http://store.steampowered.com/search/?developer=Phobic%20Studios'),
('Phoenix Online Studios', 'http://store.steampowered.com/search/?developer=Phoenix%20Online%20Studios'),
('Phosphor Games', 'http://store.steampowered.com/search/?developer=Phosphor%20Games'),
('Phr00t''s Software', 'http://store.steampowered.com/search/?developer=Phr00t%27s%20Software'),
('Pieces Interactive', 'http://store.steampowered.com/search/?developer=Pieces%20Interactive'),
('Pilgway', 'http://store.steampowered.com/search/?developer=Pilgway'),
('PipeStudio', 'http://store.steampowered.com/search/?developer=PipeStudio'),
('Piranha Bytes', 'http://store.steampowered.com/search/?developer=Piranha%20Bytes'),
('Piranha – Bytes', 'http://store.steampowered.com/search/?developer=Piranha%20%E2%80%93%20Bytes%20'),
('Pirates, Vikings and Knights II Team', 'http://store.steampowered.com/search/?developer=Pirates%2C%20Vikings%20and%20Knights%20II%20Team'),
('Pivotal Games', 'http://store.steampowered.com/search/?developer=Pivotal%20Games'),
('Pixel Revolution', 'http://store.steampowered.com/search/?developer=Pixel%20Revolution'),
('Pixelante Game Studios', 'http://store.steampowered.com/search/?developer=Pixelante%20Game%20Studios'),
('Plan of Attack Team', 'http://store.steampowered.com/search/?developer=Plan%20of%20Attack%20Team'),
('Planet Moon Studios', 'http://store.steampowered.com/search/?developer=Planet%20Moon%20Studios'),
('Plastic Piranha', 'http://store.steampowered.com/search/?developer=Plastic%20Piranha'),
('Platine Dispositif', 'http://store.steampowered.com/search/?developer=Platine%20Dispositif'),
('PLAY', 'http://store.steampowered.com/search/?developer=PLAY'),
('Playbrains', 'http://store.steampowered.com/search/?developer=Playbrains'),
('Playdead', 'http://store.steampowered.com/search/?developer=Playdead'),
('PlayFirst', 'http://store.steampowered.com/search/?developer=PlayFirst'),
('Playrix Entertainment', 'http://store.steampowered.com/search/?developer=Playrix%20Entertainment'),
('Playstos Entertainment', 'http://store.steampowered.com/search/?developer=Playstos%20Entertainment'),
('PlayWay S.A.', 'http://store.steampowered.com/search/?developer=PlayWay%20S.A.'),
('Pocketwatch Games', 'http://store.steampowered.com/search/?developer=Pocketwatch%20Games'),
('Point Five Projects', 'http://store.steampowered.com/search/?developer=Point%20Five%20Projects'),
('PolyPusher Studios', 'http://store.steampowered.com/search/?developer=PolyPusher%20Studios'),
('Polytron Corporation', 'http://store.steampowered.com/search/?developer=Polytron%20Corporation'),
('PomPom', 'http://store.steampowered.com/search/?developer=PomPom'),
('PomPom Games', 'http://store.steampowered.com/search/?developer=PomPom%20Games'),
('PopCap Games', 'http://store.steampowered.com/search/?developer=PopCap%20Games'),
('PopCap Games, Inc.', 'http://store.steampowered.com/search/?developer=PopCap%20Games%2C%20Inc.'),
('Poppermost Productions', 'http://store.steampowered.com/search/?developer=Poppermost%20Productions'),
('PopTop', 'http://store.steampowered.com/search/?developer=PopTop'),
('PopTop Software', 'http://store.steampowered.com/search/?developer=PopTop%20Software'),
('Positech Games', 'http://store.steampowered.com/search/?developer=Positech%20Games'),
('Power of 2', 'http://store.steampowered.com/search/?developer=Power%20of%202'),
('Press Play', 'http://store.steampowered.com/search/?developer=Press%20Play'),
('Prima Games', 'http://store.steampowered.com/search/?developer=Prima%20Games'),
('ProjectorGames', 'http://store.steampowered.com/search/?developer=ProjectorGames'),
('Promotion Software', 'http://store.steampowered.com/search/?developer=Promotion%20Software'),
('Proper Games', 'http://store.steampowered.com/search/?developer=Proper%20Games'),
('Provox Games', 'http://store.steampowered.com/search/?developer=Provox%20Games%20'),
('Psyonix', 'http://store.steampowered.com/search/?developer=Psyonix'),
('Punchers Impact', 'http://store.steampowered.com/search/?developer=Punchers%20Impact');
INSERT IGNORE INTO developers (name, website) VALUES
('Puny Human Games', 'http://store.steampowered.com/search/?developer=Puny%20Human%20Games'),
('Puppygames', 'http://store.steampowered.com/search/?developer=Puppygames'),
('PV Games', 'http://store.steampowered.com/search/?developer=PV%20Games'),
('PVKII Team', 'http://store.steampowered.com/search/?developer=PVKII%20Team'),
('Pwnee Studios', 'http://store.steampowered.com/search/?developer=Pwnee%20Studios'),
('Pyro Studios', 'http://store.steampowered.com/search/?developer=Pyro%20Studios'),
('Q Entertainment Inc.', 'http://store.steampowered.com/search/?developer=Q%20Entertainment%20Inc.'),
('Q-Games, Ltd.', 'http://store.steampowered.com/search/?developer=Q-Games%2C%20Ltd.'),
('QCF Design', 'http://store.steampowered.com/search/?developer=QCF%20Design'),
('Qooc Software', 'http://store.steampowered.com/search/?developer=Qooc%20Software%20'),
('Quadriga', 'http://store.steampowered.com/search/?developer=Quadriga'),
('Quadriga Games', 'http://store.steampowered.com/search/?developer=Quadriga%20Games'),
('Quantic Dream', 'http://store.steampowered.com/search/?developer=Quantic%20Dream'),
('Queasy Games', 'http://store.steampowered.com/search/?developer=Queasy%20Games'),
('R C Knight', 'http://store.steampowered.com/search/?developer=R%20C%20Knight'),
('Radial Games Corp', 'http://store.steampowered.com/search/?developer=Radial%20Games%20Corp'),
('Radical Entertainment', 'http://store.steampowered.com/search/?developer=Radical%20Entertainment'),
('Radioactive Software', 'http://store.steampowered.com/search/?developer=Radioactive%20Software'),
('Radon Labs', 'http://store.steampowered.com/search/?developer=Headup%20Games%20%2F%20Radon%20Labs'),
('Ragequit Corporation', 'http://store.steampowered.com/search/?developer=Ragequit%20Corporation'),
('Ragtag Studio', 'http://store.steampowered.com/search/?developer=Ragtag%20Studio'),
('Rail Simulator.com', 'http://store.steampowered.com/search/?developer=Rail%20Simulator.com'),
('RailSimulator.com', 'http://store.steampowered.com/search/?developer=RailSimulator.com'),
('Rain Games', 'http://store.steampowered.com/search/?developer=Rain%20Games'),
('Rainbow', 'http://store.steampowered.com/search/?developer=Rainbow'),
('Rake In Grass', 'http://store.steampowered.com/search/?developer=Rake%20In%20Grass'),
('Ratloop Asia', 'http://store.steampowered.com/search/?developer=Ratloop%20Asia'),
('Raven Software', 'http://store.steampowered.com/search/?developer=Raven%20Software'),
('RavenSoft / id Software', 'http://store.steampowered.com/search/?developer=RavenSoft%20%2F%20id%20Software'),
('Razer', 'http://store.steampowered.com/search/?developer=Razer'),
('RC Knight', 'http://store.steampowered.com/search/?developer=RC%20Knight'),
('Re-Logic', 'http://store.steampowered.com/search/?developer=Re-Logic'),
('React Games', 'http://store.steampowered.com/search/?developer=React%20Games'),
('Reality Pump', 'http://store.steampowered.com/search/?developer=Reality%20Pump'),
('Reality Pump Studios', 'http://store.steampowered.com/search/?developer=Reality%20Pump%20Studios'),
('Realmforge Studios', 'http://store.steampowered.com/search/?developer=Realmforge%20Studios'),
('Realtime Worlds', 'http://store.steampowered.com/search/?developer=Realtime%20Worlds'),
('Rebellion', 'http://store.steampowered.com/search/?developer=Rebellion'),
('Recoil Games', 'http://store.steampowered.com/search/?developer=Recoil%20Games'),
('Red Barrels', 'http://store.steampowered.com/search/?developer=Red%20Barrels'),
('Red Chain', 'http://store.steampowered.com/search/?developer=Red%20Chain'),
('Red Dot Games', 'http://store.steampowered.com/search/?developer=Red%20Dot%20Games'),
('RED DUCK Inc.', 'http://store.steampowered.com/search/?developer=RED%20DUCK%20Inc.'),
('Red Redemption', 'http://store.steampowered.com/search/?developer=Red%20Redemption'),
('Red Rocket Games', 'http://store.steampowered.com/search/?developer=Red%20Rocket%20Games'),
('Red Storm Entertainment', 'http://store.steampowered.com/search/?developer=Red%20Storm%20Entertainment'),
('Redlynx', 'http://store.steampowered.com/search/?developer=Redlynx'),
('Redlynx Ltd', 'http://store.steampowered.com/search/?developer=Redlynx%20Ltd'),
('Reflexive Entertainment', 'http://store.steampowered.com/search/?developer=Reflexive%20Entertainment'),
('Regolith Games', 'http://store.steampowered.com/search/?developer=Regolith%20Games'),
('Related', 'http://store.steampowered.com/search/?developer=Related'),
('Related Designs', 'http://store.steampowered.com/search/?developer=Related%20Designs'),
('Relentless Software', 'http://store.steampowered.com/search/?developer=Relentless%20Software'),
('Relic', 'http://store.steampowered.com/search/?developer=Relic'),
('Relic Entertainment', 'http://store.steampowered.com/search/?developer=Relic%20Entertainment'),
('Reloaded Productions', 'http://store.steampowered.com/search/?developer=Reloaded%20Productions'),
('Remar Games', 'http://store.steampowered.com/search/?developer=Remar%20Games'),
('Remedy Entertainment', 'http://store.steampowered.com/search/?developer=Remedy%20Entertainment'),
('Remedy Entertainment Ltd.', 'http://store.steampowered.com/search/?developer=Remedy%20Entertainment%20Ltd.'),
('Remode', 'http://store.steampowered.com/search/?developer=Remode'),
('Renegade Kid', 'http://store.steampowered.com/search/?developer=Renegade%20Kid'),
('Replay Studios', 'http://store.steampowered.com/search/?developer=Replay%20Studios'),
('Reptile Games', 'http://store.steampowered.com/search/?developer=Reptile%20Games'),
('Retro Affect', 'http://store.steampowered.com/search/?developer=Retro%20Affect'),
('Retro Affect & WiL Whitlark', 'http://store.steampowered.com/search/?developer=Retro%20Affect%20%26%20WiL%20Whitlark'),
('Retro64, Inc.', 'http://store.steampowered.com/search/?developer=Retro64%2C%20Inc.'),
('Reverie World Studios', 'http://store.steampowered.com/search/?developer=Reverie%20World%20Studios'),
('Revolution Software Ltd', 'http://store.steampowered.com/search/?developer=Revolution%20Software%20Ltd'),
('Rich Vreeland (Disasterpeace)', 'http://store.steampowered.com/search/?developer=Rich%20Vreeland%20%28Disasterpeace%29'),
('Richard Hofmeier', 'http://store.steampowered.com/search/?developer=Richard%20Hofmeier'),
('Richard Perrin', 'http://store.steampowered.com/search/?developer=Richard%20Perrin'),
('RichMakeGame', 'http://store.steampowered.com/search/?developer=RichMakeGame'),
('Riot Act Team', 'http://store.steampowered.com/search/?developer=Riot%20Act%20Team'),
('Riot Games', 'http://store.steampowered.com/search/?developer=Riot%20Games'),
('Rising Star Games', 'http://store.steampowered.com/search/?developer=Rising%20Star%20Games'),
('Rising Storm Team', 'http://store.steampowered.com/search/?developer=Rising%20Storm%20Team'),
('Ritual Entertainment', 'http://store.steampowered.com/search/?developer=Ritual%20Entertainment'),
('Robomodo', 'http://store.steampowered.com/search/?developer=Robomodo'),
('Robot Entertainment', 'http://store.steampowered.com/search/?developer=Robot%20Entertainment'),
('Robotronic Games', 'http://store.steampowered.com/search/?developer=Robotronic%20Games'),
('Rock 24 Team', 'http://store.steampowered.com/search/?developer=Rock%2024%20Team'),
('Rocket Bear Games', 'http://store.steampowered.com/search/?developer=Rocket%20Bear%20Games'),
('Rockstar Games', 'http://store.steampowered.com/search/?developer=Rockstar%20Games'),
('Rockstar Leeds', 'http://store.steampowered.com/search/?developer=Rockstar%20Leeds'),
('Rockstar New England', 'http://store.steampowered.com/search/?developer=Rockstar%20New%20England'),
('Rockstar North', 'http://store.steampowered.com/search/?developer=Rockstar%20North'),
('Rockstar North / Toronto', 'http://store.steampowered.com/search/?developer=Rockstar%20North%20%2F%20Toronto'),
('Rockstar San Diego', 'http://store.steampowered.com/search/?developer=Rockstar%20San%20Diego'),
('Rockstar Studios', 'http://store.steampowered.com/search/?developer=Rockstar%20Studios'),
('Rockstar Toronto', 'http://store.steampowered.com/search/?developer=Rockstar%20Toronto'),
('Rocksteady Studios', 'http://store.steampowered.com/search/?developer=Rocksteady%20Studios'),
('Rogue Entertainment', 'http://store.steampowered.com/search/?developer=Rogue%20Entertainment'),
('Roman Syrovatka', 'http://store.steampowered.com/search/?developer=Roman%20Syrovatka'),
('Ronimo Games', 'http://store.steampowered.com/search/?developer=Ronimo%20Games'),
('ROSSO INDEX K.K.', 'http://store.steampowered.com/search/?developer=ROSSO%20INDEX%20K.K.'),
('Rovio Entertainment Ltd', 'http://store.steampowered.com/search/?developer=Rovio%20Entertainment%20Ltd'),
('RTL interactive', 'http://store.steampowered.com/search/?developer=RTL%20interactive'),
('Rubicon Development', 'http://store.steampowered.com/search/?developer=Rubicon%20Development'),
('Rudolf Kremers & Alex May', 'http://store.steampowered.com/search/?developer=Rudolf%20Kremers%20%26%20Alex%20May'),
('Rune Forge', 'http://store.steampowered.com/search/?developer=Rune%20Forge'),
('RuneStorm', 'http://store.steampowered.com/search/?developer=RuneStorm'),
('Runewaker', 'http://store.steampowered.com/search/?developer=Runewaker'),
('Runic Games', 'http://store.steampowered.com/search/?developer=Runic%20Games'),
('Running With Scissors', 'http://store.steampowered.com/search/?developer=Running%20With%20Scissors'),
('S2 Games, LLC', 'http://store.steampowered.com/search/?developer=S2%20Games%2C%20LLC'),
('Saber Interactive', 'http://store.steampowered.com/search/?developer=Saber%20Interactive'),
('Sabi Games', 'http://store.steampowered.com/search/?developer=Sabi%20Games'),
('Saibot Studios', 'http://store.steampowered.com/search/?developer=Saibot%20Studios'),
('SaintXi', 'http://store.steampowered.com/search/?developer=SaintXi'),
('Sakari Indie', 'http://store.steampowered.com/search/?developer=Sakari%20Indie'),
('Sakari Indie & GriN', 'http://store.steampowered.com/search/?developer=Sakari%20Indie%20%26%20GriN'),
('Sandlot Games', 'http://store.steampowered.com/search/?developer=Sandlot%20Games'),
('Sandstorm Productions', 'http://store.steampowered.com/search/?developer=Sandstorm%20Productions'),
('Sandswept Studios', 'http://store.steampowered.com/search/?developer=Sandswept%20Studios'),
('Santa Ragione', 'http://store.steampowered.com/search/?developer=Santa%20Ragione'),
('Sanzaru Games', 'http://store.steampowered.com/search/?developer=Sanzaru%20Games'),
('Sarbakan', 'http://store.steampowered.com/search/?developer=Sarbakan'),
('Sauropod Studio', 'http://store.steampowered.com/search/?developer=Sauropod%20Studio'),
('Science and Industry Team', 'http://store.steampowered.com/search/?developer=Science%20and%20Industry%20Team'),
('Scientifically Proven', 'http://store.steampowered.com/search/?developer=Scientifically%20Proven'),
('Scirra', 'http://store.steampowered.com/search/?developer=Scirra'),
('Screwfly', 'http://store.steampowered.com/search/?developer=Screwfly'),
('SCS Software', 'http://store.steampowered.com/search/?developer=SCS%20Software'),
('Seamless Entertainment', 'http://store.steampowered.com/search/?developer=Seamless%20Entertainment'),
('Sean Hogan and Jonathan Kittaka', 'http://store.steampowered.com/search/?developer=Sean%20Hogan%20and%20Jonathan%20Kittaka'),
('Secret Base', 'http://store.steampowered.com/search/?developer=Secret%20Base'),
('Secret Exit Ltd.', 'http://store.steampowered.com/search/?developer=Secret%20Exit%20Ltd.'),
('Seed Studio', 'http://store.steampowered.com/search/?developer=Seed%20Studio'),
('SeeThrough Studios', 'http://store.steampowered.com/search/?developer=SeeThrough%20Studios'),
('SEGA', 'http://store.steampowered.com/search/?developer=SEGA'),
('Sega Racing Studio', 'http://store.steampowered.com/search/?developer=Sega%20Racing%20Studio'),
('SEGA Studios Australia', 'http://store.steampowered.com/search/?developer=SEGA%20Studios%20Australia'),
('Serellan LLC', 'http://store.steampowered.com/search/?developer=Serellan%20LLC'),
('Serious Brew', 'http://store.steampowered.com/search/?developer=Serious%20Brew'),
('Serious Brothers', 'http://store.steampowered.com/search/?developer=Serious%20Brothers'),
('Shadow Planet Productions', 'http://store.steampowered.com/search/?developer=Shadow%20Planet%20Productions'),
('ShadowShifters', 'http://store.steampowered.com/search/?developer=ShadowShifters'),
('Shiny Entertainment', 'http://store.steampowered.com/search/?developer=Shiny%20Entertainment'),
('Shiro Games', 'http://store.steampowered.com/search/?developer=Shiro%20Games'),
('Shiver Games', 'http://store.steampowered.com/search/?developer=Shiver%20Games'),
('Shorebound Studios', 'http://store.steampowered.com/search/?developer=Shorebound%20Studios'),
('Shovsoft', 'http://store.steampowered.com/search/?developer=Shovsoft'),
('SI Games', 'http://store.steampowered.com/search/?developer=SI%20Games'),
('Sick Puppies', 'http://store.steampowered.com/search/?developer=Sick%20Puppies'),
('Sidhe', 'http://store.steampowered.com/search/?developer=Sidhe'),
('Sidhe Interactive', 'http://store.steampowered.com/search/?developer=Sidhe%20Interactive'),
('Sigma Team Inc.', 'http://store.steampowered.com/search/?developer=Sigma%20Team%20Inc.'),
('Signal Studios', 'http://store.steampowered.com/search/?developer=Signal%20Studios'),
('Silent Dreams', 'http://store.steampowered.com/search/?developer=Silent%20Dreams'),
('Silver Wish Games', 'http://store.steampowered.com/search/?developer=Silver%20Wish%20Games'),
('Silverball Studios', 'http://store.steampowered.com/search/?developer=Silverball%20Studios'),
('SilverSphereStudios', 'http://store.steampowered.com/search/?developer=SilverSphereStudios'),
('SimBin', 'http://store.steampowered.com/search/?developer=SimBin'),
('SimBin Studios AB', 'http://store.steampowered.com/search/?developer=SimBin%20Studios%20AB'),
('Simon Roth', 'http://store.steampowered.com/search/?developer=Simon%20Roth'),
('Sixense Studios', 'http://store.steampowered.com/search/?developer=Sixense%20Studios'),
('Size Five Games', 'http://store.steampowered.com/search/?developer=Size%20Five%20Games'),
('SkeinGlobe', 'http://store.steampowered.com/search/?developer=SkeinGlobe'),
('Sky Fallen', 'http://store.steampowered.com/search/?developer=Sky%20Fallen'),
('Skybox', 'http://store.steampowered.com/search/?developer=Skybox'),
('SkyFallen Entertainment', 'http://store.steampowered.com/search/?developer=SkyFallen%20Entertainment'),
('SkyGoblin', 'http://store.steampowered.com/search/?developer=SkyGoblin'),
('SkyRiver Studios', 'http://store.steampowered.com/search/?developer=SkyRiver%20Studios'),
('Slam', 'http://store.steampowered.com/search/?developer=Slam'),
('Slam Dunk Studios', 'http://store.steampowered.com/search/?developer=Slam%20Dunk%20Studios'),
('Slant Six Games', 'http://store.steampowered.com/search/?developer=Slant%20Six%20Games'),
('Sledgehammer', 'http://store.steampowered.com/search/?developer=Sledgehammer'),
('Sledgehammer Games', 'https://store.steampowered.com/search/?developer=Sledgehammer%20Games'),
('Slightly Mad Studios', 'http://store.steampowered.com/search/?developer=Slightly%20Mad%20Studios'),
('Smashball Labs LLC', 'http://store.steampowered.com/search/?developer=Smashball%20Labs%20LLC'),
('Smestorp Limited', 'http://store.steampowered.com/search/?developer=Smestorp%20Limited'),
('SmokeBox', 'http://store.steampowered.com/search/?developer=SmokeBox'),
('Smudged Cat Games Ltd', 'http://store.steampowered.com/search/?developer=Smudged%20Cat%20Games%20Ltd'),
('SNK Games', 'http://store.steampowered.com/search/?developer=SNK%20Games'),
('SNK Playmore', 'http://store.steampowered.com/search/?developer=SNK%20Playmore'),
('Snowbird Games', 'http://store.steampowered.com/search/?developer=Snowbird%20Games'),
('Snowblind Studios', 'http://store.steampowered.com/search/?developer=Snowblind%20Studios'),
('SoftLab-NSK', 'http://store.steampowered.com/search/?developer=SoftLab-NSK'),
('Soldak Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Soldak%20Entertainment%2C%20Inc.'),
('Sonalysts', 'http://store.steampowered.com/search/?developer=Sonalysts'),
('Songquito UG', 'http://store.steampowered.com/search/?developer=Songquito%20UG'),
('Sonic Boom Games', 'http://store.steampowered.com/search/?developer=Sonic%20Boom%20Games'),
('Sony Online Entertainment', 'http://store.steampowered.com/search/?developer=Sony%20Online%20Entertainment'),
('Sony Online Entertainment, LLC.', 'http://store.steampowered.com/search/?developer=Sony%20Online%20Entertainment%2C%20LLC.'),
('Sos', 'http://store.steampowered.com/search/?developer=Sos'),
('Soulid Studio', 'http://store.steampowered.com/search/?developer=Soulid%20Studio'),
('Source Forts Team', 'http://store.steampowered.com/search/?developer=Source%20Forts%20Team'),
('Source Studio Ltd.', 'http://store.steampowered.com/search/?developer=Source%20Studio%20Ltd.'),
('Southend', 'http://store.steampowered.com/search/?developer=Southend'),
('Space Budgie', 'http://store.steampowered.com/search/?developer=Space%20Budgie'),
('Spaces of Play', 'http://store.steampowered.com/search/?developer=Spaces%20of%20Play'),
('Spark Unlimited', 'http://store.steampowered.com/search/?developer=Spark%20Unlimited'),
('sparsevector', 'http://store.steampowered.com/search/?developer=sparsevector'),
('Spearhead Games', 'http://store.steampowered.com/search/?developer=Spearhead%20Games'),
('Spectral Games', 'http://store.steampowered.com/search/?developer=Spectral%20Games'),
('Spellbound', 'http://store.steampowered.com/search/?developer=Spellbound'),
('Spellbound Studios', 'http://store.steampowered.com/search/?developer=Spellbound%20Studios'),
('Sperasoft, Inc.', 'http://store.steampowered.com/search/?developer=Sperasoft%2C%20Inc.'),
('Spicy Horse', 'http://store.steampowered.com/search/?developer=Spicy%20Horse'),
('Spicy Horse Games', 'http://store.steampowered.com/search/?developer=Spicy%20Horse%20Games');
INSERT IGNORE INTO developers (name, website) VALUES
('Spidermonk Entertainment', 'http://store.steampowered.com/search/?developer=Spidermonk%20Entertainment'),
('Spiders', 'http://store.steampowered.com/search/?developer=Spiders'),
('Spiderweb Software', 'http://store.steampowered.com/search/?developer=Spiderweb%20Software'),
('Spike TV', 'http://store.steampowered.com/search/?developer=Spike%20TV'),
('SpikySnail', 'http://store.steampowered.com/search/?developer=SpikySnail'),
('SpinTop Games', 'http://store.steampowered.com/search/?developer=SpinTop%20Games'),
('Spiral Game Studios', 'http://store.steampowered.com/search/?developer=Spiral%20Game%20Studios'),
('Spiral House', 'http://store.steampowered.com/search/?developer=Spiral%20House'),
('Splash Damage', 'http://store.steampowered.com/search/?developer=Splash%20Damage'),
('SPLine', 'http://store.steampowered.com/search/?developer=SPLine'),
('Spooky Squid Games Inc.', 'http://store.steampowered.com/search/?developer=Spooky%20Squid%20Games%20Inc.'),
('Sports Interactive', 'http://store.steampowered.com/search/?developer=Sports%20Interactive'),
('Sports Mogul', 'http://store.steampowered.com/search/?developer=Sports%20Mogul'),
('Sports Mogul Inc.', 'http://store.steampowered.com/search/?developer=Sports%20Mogul%20Inc.'),
('Spry Fox LLC', 'http://store.steampowered.com/search/?developer=Spry%20Fox%20LLC'),
('Spyn Doctor Games', 'http://store.steampowered.com/search/?developer=Spyn%20Doctor%20Games'),
('Squad', 'http://store.steampowered.com/search/?developer=Squad'),
('SQUARE ENIX', 'http://store.steampowered.com/search/?developer=SQUARE%20ENIX'),
('Squid In A Box Ltd', 'http://store.steampowered.com/search/?developer=Squid%20In%20A%20Box%20Ltd'),
('Stainless Games', 'http://store.steampowered.com/search/?developer=Stainless%20Games'),
('Stainless Games Ltd', 'http://store.steampowered.com/search/?developer=Stainless%20Games%20Ltd'),
('Stainless Steel Studios', 'http://store.steampowered.com/search/?developer=Stainless%20Steel%20Studios'),
('Stairway Games', 'http://store.steampowered.com/search/?developer=Stairway%20Games'),
('Star Gem Inc.', 'http://store.steampowered.com/search/?developer=Star%20Gem%20Inc.'),
('Starbreez Studios AB', 'http://store.steampowered.com/search/?developer=Starbreez%20Studios%20AB'),
('Starbreeze Studios AB', 'http://store.steampowered.com/search/?developer=Starbreeze%20Studios%20AB'),
('Stardock Entertainment', 'http://store.steampowered.com/search/?developer=Stardock%20Entertainment'),
('StarQuail Games', 'http://store.steampowered.com/search/?developer=StarQuail%20Games'),
('StarWraith 3D Games LLC', 'http://store.steampowered.com/search/?developer=StarWraith%203D%20Games%20LLC'),
('State of Play Games', 'http://store.steampowered.com/search/?developer=State%20of%20Play%20Games'),
('Steel Monkeys', 'http://store.steampowered.com/search/?developer=Steel%20Monkeys'),
('Stickman Studios', 'http://store.steampowered.com/search/?developer=Stickman%20Studios'),
('Stickmen Studios', 'http://store.steampowered.com/search/?developer=Stickmen%20Studios'),
('Stoic', 'http://store.steampowered.com/search/?developer=Stoic'),
('Stone Blade Entertainment', 'http://store.steampowered.com/search/?developer=Stone%20Blade%20Entertainment'),
('Stormregion', 'http://store.steampowered.com/search/?developer=Stormregion'),
('Stout Games', 'http://store.steampowered.com/search/?developer=Stout%20Games'),
('Straandlooper', 'http://store.steampowered.com/search/?developer=Straandlooper'),
('Strange Loop Games', 'http://store.steampowered.com/search/?developer=Strange%20Loop%20Games'),
('Strategy First', 'http://store.steampowered.com/search/?developer=Strategy%20First'),
('Strawdog Studios Ltd', 'http://store.steampowered.com/search/?developer=Strawdog%20Studios%20Ltd'),
('Streko Graphics', 'http://store.steampowered.com/search/?developer=Streko%20Graphics'),
('Streum On Studio', 'http://store.steampowered.com/search/?developer=Streum%20On%20Studio'),
('Studio Bean', 'http://store.steampowered.com/search/?developer=Studio%20Bean'),
('Studio Evil', 'http://store.steampowered.com/search/?developer=Studio%20Evil'),
('Studio Fizbin', 'http://store.steampowered.com/search/?developer=Studio%20Fizbin'),
('Studio Pixel', 'http://store.steampowered.com/search/?developer=Studio%20Pixel'),
('Studio V5', 'http://store.steampowered.com/search/?developer=Studio%20V5'),
('Studio X Labs', 'http://store.steampowered.com/search/?developer=Studio%20X%20Labs'),
('Studio4', 'http://store.steampowered.com/search/?developer=Studio4'),
('Stunlock Studios', 'http://store.steampowered.com/search/?developer=Stunlock%20Studios'),
('Stygian Software', 'http://store.steampowered.com/search/?developer=Stygian%20Software'),
('Subatomic Studios LLC', 'http://store.steampowered.com/search/?developer=Subatomic%20Studios%20LLC'),
('Subset Games', 'http://store.steampowered.com/search/?developer=Subset%20Games'),
('Subsoap', 'http://store.steampowered.com/search/?developer=Subsoap'),
('Subterranean Games', 'http://store.steampowered.com/search/?developer=Subterranean%20Games'),
('Sumo Digital', 'http://store.steampowered.com/search/?developer=Sumo%20Digital'),
('Sunflowers', 'http://store.steampowered.com/search/?developer=Sunflowers'),
('Sunstorm Interactive, 3D Realms', 'http://store.steampowered.com/search/?developer=Sunstorm%20Interactive%2C%203D%20Realms'),
('Superbrothers', 'http://store.steampowered.com/search/?developer=Superbrothers'),
('Supergiant Games', 'http://store.steampowered.com/search/?developer=Supergiant%20Games'),
('Supermassive Games', 'http://store.steampowered.com/search/?developer=Supermassive%20Games'),
('SuperVillain Studios', 'http://store.steampowered.com/search/?developer=SuperVillain%20Studios'),
('Suspicious Developments', 'http://store.steampowered.com/search/?developer=Suspicious%20Developments'),
('Sven Co-Op Team', 'http://store.steampowered.com/search/?developer=Sven%20Co-Op%20Team'),
('Swing Swing Submarine', 'http://store.steampowered.com/search/?developer=Swing%20Swing%20Submarine'),
('Synergy Team', 'http://store.steampowered.com/search/?developer=Synergy%20Team'),
('Synetic', 'http://store.steampowered.com/search/?developer=Synetic'),
('System Prisma', 'http://store.steampowered.com/search/?developer=System%20Prisma'),
('Talawa Games', 'http://store.steampowered.com/search/?developer=Talawa%20Games'),
('Tale of Tales', 'http://store.steampowered.com/search/?developer=Tale%20of%20Tales'),
('Tale Worlds', 'http://store.steampowered.com/search/?developer=Tale%20Worlds'),
('TaleWorlds', 'http://store.steampowered.com/search/?developer=TaleWorlds'),
('TAO', 'http://store.steampowered.com/search/?developer=TAO'),
('Targem Games', 'http://store.steampowered.com/search/?developer=Targem%20Games'),
('Tate Multimedia', 'http://store.steampowered.com/search/?developer=Tate%20Multimedia'),
('Team 6 Studios', 'http://store.steampowered.com/search/?developer=Team%206%20Studios'),
('Team Bondi', 'http://store.steampowered.com/search/?developer=Team%20Bondi'),
('Team Chivalry', 'http://store.steampowered.com/search/?developer=Team%20Chivalry'),
('Team Lineage II', 'http://store.steampowered.com/search/?developer=Team%20Lineage%20II'),
('Team Meat', 'http://store.steampowered.com/search/?developer=Team%20Meat'),
('Team Psykskallar', 'http://store.steampowered.com/search/?developer=Team%20Psykskallar'),
('Team17 Digital Ltd.', 'http://store.steampowered.com/search/?developer=Team17%20Digital%20Ltd.'),
('Team17 Software Ltd.', 'http://store.steampowered.com/search/?developer=Team17%20Software%20Ltd.'),
('Team2Bit', 'http://store.steampowered.com/search/?developer=Team2Bit'),
('Techland', 'http://store.steampowered.com/search/?developer=Techland'),
('Technetium Games', 'http://store.steampowered.com/search/?developer=Technetium%20Games'),
('TECMO KOEI GAMES', 'http://store.steampowered.com/search/?developer=TECMO%20KOEI%20GAMES'),
('Teknopants', 'http://store.steampowered.com/search/?developer=Teknopants'),
('Telltale Games', 'http://store.steampowered.com/search/?developer=Telltale%20Games'),
('Tennen-sozai', 'http://store.steampowered.com/search/?developer=Tennen-sozai'),
('Teotl Studios', 'http://store.steampowered.com/search/?developer=Teotl%20Studios'),
('Tequila Works, S.L.', 'http://store.steampowered.com/search/?developer=Tequila%20Works%2C%20S.L.'),
('Terminal Reality', 'http://store.steampowered.com/search/?developer=Terminal%20Reality'),
('Terminal Reality, Inc.', 'http://store.steampowered.com/search/?developer=Terminal%20Reality%2C%20Inc.'),
('Terry Cavanagh', 'http://store.steampowered.com/search/?developer=Terry%20Cavanagh'),
('Test3 Projects', 'http://store.steampowered.com/search/?developer=Test3%20Projects'),
('The Battle Grounds Team', 'http://store.steampowered.com/search/?developer=The%20Battle%20Grounds%20Team'),
('The Behemoth', 'http://store.steampowered.com/search/?developer=The%20Behemoth'),
('The Binary Mill', 'http://store.steampowered.com/search/?developer=The%20Binary%20Mill'),
('The Chinese Room', 'http://store.steampowered.com/search/?developer=The%20Chinese%20Room'),
('The Collective', 'http://store.steampowered.com/search/?developer=The%20Collective'),
('The Creative Assembly', 'http://store.steampowered.com/search/?developer=The%20Creative%20Assembly'),
('The Farm 51', 'http://store.steampowered.com/search/?developer=The%20Farm%2051'),
('The Foundry', 'http://store.steampowered.com/search/?developer=The%20Foundry'),
('The Fullbright Company', 'http://store.steampowered.com/search/?developer=The%20Fullbright%20Company'),
('The Fun Pimps', 'http://store.steampowered.com/search/?developer=The%20Fun%20Pimps'),
('The Men Who Wear Many Hats', 'http://store.steampowered.com/search/?developer=The%20Men%20Who%20Wear%20Many%20Hats'),
('The Odd Gentlemen', 'http://store.steampowered.com/search/?developer=The%20Odd%20Gentlemen'),
('The Sims Studio', 'http://store.steampowered.com/search/?developer=The%20Sims%20Studio'),
('The Specialists Team', 'http://store.steampowered.com/search/?developer=The%20Specialists%20Team'),
('The Story Mechanics', 'http://store.steampowered.com/search/?developer=The%20Story%20Mechanics'),
('The Trenches Team', 'http://store.steampowered.com/search/?developer=The%20Trenches%20Team'),
('The Writer Zone', 'http://store.steampowered.com/search/?developer=The%20Writer%20Zone'),
('thechineseroom & Robert Briscoe', 'http://store.steampowered.com/search/?developer=thechineseroom%20%26%20Robert%20Briscoe'),
('Thinking Studios', 'http://store.steampowered.com/search/?developer=Thinking%20Studios'),
('Thomson Interactive', 'http://store.steampowered.com/search/?developer=Thomson%20Interactive'),
('Threaks', 'http://store.steampowered.com/search/?developer=Threaks'),
('Three Donkeys LLC', 'http://store.steampowered.com/search/?developer=Three%20Donkeys%20LLC'),
('Three Gates', 'http://store.steampowered.com/search/?developer=Three%20Gates'),
('Three Rings', 'http://store.steampowered.com/search/?developer=Three%20Rings'),
('Three Sprockets', 'http://store.steampowered.com/search/?developer=Three%20Sprockets'),
('Tiger Style', 'http://store.steampowered.com/search/?developer=Tiger%20Style'),
('TikGames', 'http://store.steampowered.com/search/?developer=TikGames'),
('Tilted Mill Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Tilted%20Mill%20Entertainment%2C%20Inc.'),
('Timegate', 'http://store.steampowered.com/search/?developer=Timegate'),
('TimeGate Studios', 'http://store.steampowered.com/search/?developer=TimeGate%20Studios'),
('Tindalos Interactive', 'http://store.steampowered.com/search/?developer=Tindalos%20Interactive'),
('tinyBuild', 'http://store.steampowered.com/search/?developer=tinyBuild'),
('TML Studios', 'http://store.steampowered.com/search/?developer=TML%20Studios'),
('Tomkorp Computer Solutions Inc.', 'http://store.steampowered.com/search/?developer=Tomkorp%20Computer%20Solutions%20Inc.'),
('Tomorrow Corporation', 'http://store.steampowered.com/search/?developer=Tomorrow%20Corporation'),
('ToonTRAXX Studios', 'http://store.steampowered.com/search/?developer=Toontraxx%20Studios'),
('Topware', 'http://store.steampowered.com/search/?developer=Topware'),
('Topware Interactive', 'http://store.steampowered.com/search/?developer=Topware%20Interactive'),
('TORaIKI', 'http://store.steampowered.com/search/?developer=TORaIKI'),
('Torn Banner Studios', 'http://store.steampowered.com/search/?developer=Torn%20Banner%20Studios'),
('Torus Games', 'http://store.steampowered.com/search/?developer=Torus%20Games'),
('Total Eclipse', 'http://store.steampowered.com/search/?developer=Total%20Eclipse'),
('Totalize Media', 'http://store.steampowered.com/search/?developer=Totalize%20Media'),
('Totem Games', 'http://store.steampowered.com/search/?developer=Totem%20Games'),
('Toxic Games', 'http://store.steampowered.com/search/?developer=Toxic%20Games'),
('Tragnarion Studios', 'http://store.steampowered.com/search/?developer=Tragnarion%20Studios'),
('Transmission Games', 'http://store.steampowered.com/search/?developer=Transmission%20Games'),
('Trapdoor Inc.', 'http://store.steampowered.com/search/?developer=Trapdoor%20Inc.'),
('Trashmasters', 'http://store.steampowered.com/search/?developer=Trashmasters'),
('Traveller''s Tales', 'http://store.steampowered.com/search/?developer=Traveller%27s%20Tales'),
('Treexy', 'http://store.steampowered.com/search/?developer=Treexy'),
('Trendy Entertainment', 'http://store.steampowered.com/search/?developer=Trendy%20Entertainment'),
('Treyarch', 'http://store.steampowered.com/search/?developer=Treyarch'),
('Tribute Games', 'http://store.steampowered.com/search/?developer=Tribute%20Games'),
('Tribute Games Inc.', 'http://store.steampowered.com/search/?developer=Tribute%20Games%20Inc.'),
('Trickstar Games', 'http://store.steampowered.com/search/?developer=Trickstar%20Games'),
('Trilobyte Games', 'http://store.steampowered.com/search/?developer=Trilobyte%20Games'),
('Trine Studios', 'http://store.steampowered.com/search/?developer=Trine%20Studios'),
('Trinoteam', 'http://store.steampowered.com/search/?developer=Trinoteam'),
('Trion Worlds', 'http://store.steampowered.com/search/?developer=Trion%20Worlds'),
('Triple.B.Titles', 'http://store.steampowered.com/search/?developer=Triple.B.Titles'),
('Tripwire Interactive', 'http://store.steampowered.com/search/?developer=Tripwire%20Interactive'),
('Triumph Studios', 'http://store.steampowered.com/search/?developer=Triumph%20Studios'),
('Troika Games', 'http://store.steampowered.com/search/?developer=Troika%20Games'),
('Troxit Service', 'http://store.steampowered.com/search/?developer=Troxit%20Service'),
('TrueThought', 'http://store.steampowered.com/search/?developer=TrueThought'),
('TT Games', 'http://store.steampowered.com/search/?developer=TT%20Games'),
('Turbine, Inc.', 'http://store.steampowered.com/search/?developer=Turbine%2C%20Inc.'),
('TURBO TAPE GAMES', 'http://store.steampowered.com/search/?developer=TURBO%20TAPE%20GAMES'),
('Turtle Cream', 'http://store.steampowered.com/search/?developer=Turtle%20Cream'),
('TWELVE', 'http://store.steampowered.com/search/?developer=TWELVE'),
('Twisted Pixel Games', 'http://store.steampowered.com/search/?developer=Twisted%20Pixel%20Games'),
('Two Tribes', 'http://store.steampowered.com/search/?developer=Two%20Tribes'),
('Ty Taylor and Mario Castañeda', 'http://store.steampowered.com/search/?developer=Ty%20Taylor%20and%20Mario%20Casta%C3%B1eda'),
('U.S. Army', 'http://store.steampowered.com/search/?developer=U.S.%20Army'),
('Uber Entertainment', 'http://store.steampowered.com/search/?developer=Uber%20Entertainment'),
('UBIart Montpellier', 'http://store.steampowered.com/search/?developer=UBIart%20Montpellier'),
('Ubisoft', 'http://store.steampowered.com/search/?developer=Ubisoft'),
('Ubisoft - San Francisco', 'http://store.steampowered.com/search/?developer=Ubisoft%20-%20San%20Francisco'),
('Ubisoft Blue Byte Studio', 'http://store.steampowered.com/search/?developer=Ubisoft%20Blue%20Byte%20Studio'),
('Ubisoft Bucharest Studio', 'http://store.steampowered.com/search/?developer=Ubisoft%20Bucharest%20Studio'),
('Ubisoft Bulgaria', 'http://store.steampowered.com/search/?developer=Ubisoft%20Bulgaria'),
('Ubisoft Montpellier', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montpellier'),
('Ubisoft Montreal', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montreal'),
('Ubisoft Montreal, Massive Entertainment, and Ubisoft Shanghai', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montreal%2C%20Massive%20Entertainment%2C%20and%20Ubisoft%20Shanghai'),
('Ubisoft Montréal', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montr%C3%A9al'),
('Ubisoft Paris', 'http://store.steampowered.com/search/?developer=Ubisoft%20Paris'),
('Ubisoft Quebec', 'http://store.steampowered.com/search/?developer=Ubisoft%20Quebec'),
('Ubisoft Reflections', 'http://store.steampowered.com/search/?developer=Ubisoft%20Reflections'),
('Ubisoft Romania', 'http://store.steampowered.com/search/?developer=Ubisoft%20Romania'),
('Ubisoft Shanghaï', 'http://store.steampowered.com/search/?developer=Ubisoft%20%20Shangha%C3%AF'),
('Ubisoft Sofia', 'http://store.steampowered.com/search/?developer=Ubisoft%20Sofia'),
('Ubisoft Toronto', 'http://store.steampowered.com/search/?developer=Ubisoft%20Toronto'),
('Ubisoft – San Francisco', 'http://store.steampowered.com/search/?developer=Ubisoft%20%E2%80%93%20San%20Francisco'),
('UIG', 'http://store.steampowered.com/search/?developer=UIG'),
('Umix', 'http://store.steampowered.com/search/?developer=Umix'),
('Undead Labs', 'http://store.steampowered.com/search/?developer=Undead%20Labs'),
('Unicorn Games Studio', 'http://store.steampowered.com/search/?developer=Unicorn%20Games%20Studio'),
('Unigine Corp.', 'http://store.steampowered.com/search/?developer=Unigine%20Corp.'),
('Unigine LLC.', 'http://store.steampowered.com/search/?developer=Unigine%20LLC.'),
('United Front Games', 'http://store.steampowered.com/search/?developer=United%20Front%20Games'),
('United Independent Entertainment GmbH', 'http://store.steampowered.com/search/?developer=United%20Independent%20Entertainment%20GmbH'),
('United Soft Media', 'http://store.steampowered.com/search/?developer=United%20Soft%20Media');
INSERT IGNORE INTO developers (name, website) VALUES
('Unknown Worlds', 'http://store.steampowered.com/search/?developer=Unknown%20Worlds'),
('Unknown Worlds Entertainment', 'http://store.steampowered.com/search/?developer=Unknown%20Worlds%20Entertainment'),
('Upper Byte Studio', 'http://store.steampowered.com/search/?developer=Upper%20Byte%20Studio'),
('Valve', 'http://store.steampowered.com/search/?developer=Valve'),
('Vampire Slayer', 'http://store.steampowered.com/search/?developer=Vampire%20Slayer'),
('Vanguard Games', 'http://store.steampowered.com/search/?developer=Vanguard%20Games'),
('Vblank Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Vblank%20Entertainment%2C%20Inc.'),
('Vectorpark, Inc.', 'http://store.steampowered.com/search/?developer=Vectorpark%2C%20Inc.'),
('Vertigo Games BV', 'http://store.steampowered.com/search/?developer=Vertigo%20Games%20BV'),
('Vertigo Gaming', 'http://store.steampowered.com/search/?developer=Vertigo%20Gaming'),
('Vicious Cycle Software, Inc.', 'http://store.steampowered.com/search/?developer=Vicious%20Cycle%20Software%2C%20Inc.'),
('Vigil Games', 'http://store.steampowered.com/search/?developer=Vigil%20Games'),
('Virtual Heroes', 'http://store.steampowered.com/search/?developer=Virtual%20Heroes'),
('Virtual Playground', 'http://store.steampowered.com/search/?developer=Virtual%20Playground'),
('Virtual Prophecy Entertainment', 'http://store.steampowered.com/search/?developer=Virtual%20Prophecy%20Entertainment'),
('Virtual Railroads', 'http://store.steampowered.com/search/?developer=Virtual%20Railroads'),
('virtualRailroads', 'http://store.steampowered.com/search/?developer=virtualRailroads'),
('Virtuos', 'http://store.steampowered.com/search/?developer=Virtuos'),
('VIS Interactive', 'http://store.steampowered.com/search/?developer=VIS%20Interactive'),
('Visceral Games', 'http://store.steampowered.com/search/?developer=Visceral%20Games'),
('Visual Concepts', 'http://store.steampowered.com/search/?developer=Visual%20Concepts'),
('Visual Concepts Entertainment / 2K Sports', 'http://store.steampowered.com/search/?developer=Visual%20Concepts%20Entertainment%20%2F%202K%20Sports'),
('Vitali Kirpu', 'http://store.steampowered.com/search/?developer=Vitali%20Kirpu'),
('Vivid Games', 'http://store.steampowered.com/search/?developer=Vivid%20Games'),
('Vlambeer', 'http://store.steampowered.com/search/?developer=Vlambeer'),
('Vogat Interactive', 'http://store.steampowered.com/search/?developer=Vogat%20Interactive'),
('Vogster Entertainment', 'http://store.steampowered.com/search/?developer=Vogster%20Entertainment'),
('Volition', 'http://store.steampowered.com/search/?developer=Volition'),
('Volition, Inc.', 'http://store.steampowered.com/search/?developer=Volition%2C%20Inc.'),
('VStep', 'http://store.steampowered.com/search/?developer=VStep'),
('W!Games', 'http://store.steampowered.com/search/?developer=W%21Games'),
('Wadjet Eye Games', 'http://store.steampowered.com/search/?developer=Wadjet%20Eye%20Games'),
('Wales Interactive', 'http://store.steampowered.com/search/?developer=Wales%20Interactive'),
('Wanako Games', 'http://store.steampowered.com/search/?developer=Wanako%20Games'),
('Wargaming.net', 'http://store.steampowered.com/search/?developer=Wargaming.net'),
('Waterlily Games', 'http://store.steampowered.com/search/?developer=Waterlily%20Games'),
('WayForward', 'http://store.steampowered.com/search/?developer=WayForward'),
('WB Games Montreal', 'http://store.steampowered.com/search/?developer=WB%20Games%20Montreal'),
('WEBZEN', 'http://store.steampowered.com/search/?developer=WEBZEN'),
('While True Fork', 'http://store.steampowered.com/search/?developer=While%20True%20Fork'),
('White Birds Productions', 'http://store.steampowered.com/search/?developer=White%20Birds%20Productions'),
('Wideload Games', 'http://store.steampowered.com/search/?developer=Wideload%20Games'),
('Wild Games Studio', 'http://store.steampowered.com/search/?developer=Wild%20Games%20Studio'),
('Wild Shadow Studios', 'http://store.steampowered.com/search/?developer=Wild%20Shadow%20Studios'),
('WildTangent', 'http://store.steampowered.com/search/?developer=WildTangent'),
('Witch Beam', 'http://store.steampowered.com/search/?developer=Witch%20Beam'),
('Wizarbox', 'http://store.steampowered.com/search/?developer=Wizarbox'),
('Wolfire', 'http://store.steampowered.com/search/?developer=Wolfire'),
('Wolfire Games', 'http://store.steampowered.com/search/?developer=Wolfire%20Games'),
('World Forge', 'http://www.world-forge.com/'),
('Wormwood Studios', 'http://store.steampowered.com/search/?developer=Wormwood%20Studios'),
('WXP Games, LLC', 'http://store.steampowered.com/search/?developer=WXP%20Games%2C%20LLC'),
('X-Bow Software', 'http://store.steampowered.com/search/?developer=X-Bow%20Software'),
('X1 Software', 'http://store.steampowered.com/search/?developer=X1%20Software'),
('Xatrix Entertainment', 'http://store.steampowered.com/search/?developer=Xatrix%20Entertainment'),
('Xavi Canal, Ben Palgi', 'http://store.steampowered.com/search/?developer=Xavi%20Canal%2C%20Ben%20Palgi'),
('Xendex', 'http://store.steampowered.com/search/?developer=Xendex'),
('Xibalba Studios', 'http://store.steampowered.com/search/?developer=Xibalba%20Studios'),
('XII Games', 'http://store.steampowered.com/search/?developer=XII%20Games'),
('XPEC', 'http://store.steampowered.com/search/?developer=XPEC'),
('Xtal Sword', 'http://store.steampowered.com/search/?developer=Xtal%20Sword'),
('XYLA Entertainment', 'http://store.steampowered.com/search/?developer=XYLA%20Entertainment'),
('Yager', 'http://store.steampowered.com/search/?developer=Yager'),
('Yard Team', 'http://store.steampowered.com/search/?developer=Yard%20Team'),
('YeaBoing', 'http://store.steampowered.com/search/?developer=YeaBoing'),
('Yeti Trunk', 'http://store.steampowered.com/search/?developer=Yeti%20Trunk'),
('YouNeedABudget.com', 'http://store.steampowered.com/search/?developer=YouNeedABudget.com'),
('Young Horses Inc', 'http://store.steampowered.com/search/?developer=Young%20Horses%20Inc'),
('YoYo Games Ltd.', 'http://store.steampowered.com/search/?developer=YoYo%20Games%20Ltd.'),
('Yullaby', 'http://store.steampowered.com/search/?developer=Yullaby'),
('Zachtronics', 'http://store.steampowered.com/search/?developer=Zachtronics'),
('Zachtronics Industries', 'http://store.steampowered.com/search/?developer=Zachtronics%20Industries'),
('Zaratustra Productions', 'http://store.steampowered.com/search/?developer=Zaratustra%20Productions'),
('Zeal Game Studio', 'http://store.steampowered.com/search/?developer=Zeal%20Game%20Studio'),
('Zeal Game Studios', 'http://store.steampowered.com/search/?developer=Zeal%20Game%20Studios'),
('Zeboyd Games', 'http://store.steampowered.com/search/?developer=Zeboyd%20Games'),
('Zemnott', 'http://store.steampowered.com/search/?developer=Zemnott'),
('Zen Studios', 'http://store.steampowered.com/search/?developer=Zen%20Studios'),
('Zeolite Studios Inc.', 'http://store.steampowered.com/search/?developer=Zeolite%20Studios%20Inc.'),
('Zeptolab UK Limited', 'http://store.steampowered.com/search/?developer=Zeptolab%20UK%20Limited'),
('Zero Point Software', 'http://store.steampowered.com/search/?developer=Zero%20Point%20Software'),
('Zero Sum Games', 'http://store.steampowered.com/search/?developer=Zero%20Sum%20Games'),
('Zeroscale', 'http://store.steampowered.com/search/?developer=Zeroscale'),
('Zoink!', 'http://store.steampowered.com/search/?developer=Zoink%21'),
('Zombie Cow Studios', 'http://store.steampowered.com/search/?developer=Zombie%20Cow%20Studios'),
('Zombie Inc.', 'http://store.steampowered.com/search/?developer=Zombie%20Inc.'),
('Zombie Master Team', 'http://store.steampowered.com/search/?developer=Zombie%20Master%20Team'),
('Zombie Panic Team', 'http://store.steampowered.com/search/?developer=Zombie%20Panic%20Team'),
('Zombie Studios', 'http://store.steampowered.com/search/?developer=Zombie%20Studios'),
('Zombie, Inc.', 'http://store.steampowered.com/search/?developer=Zombie%2C%20Inc.'),
('ZoopTEK', 'http://store.steampowered.com/search/?developer=ZoopTEK'),
('Zootfly', 'http://store.steampowered.com/search/?developer=Zootfly'),
('Zoë Mode', 'http://store.steampowered.com/search/?developer=Zo%C3%AB%20Mode'),
('Zynga', 'http://store.steampowered.com/search/?developer=Zynga');

-- publishers: 856
INSERT IGNORE INTO publishers (name, website) VALUES
('11 bit studios', 'http://store.steampowered.com/search/?publisher=11%20bit%20studios'),
('1337 Games', 'http://store.steampowered.com/search/?publisher=1337%20Games'),
('17-BIT', 'http://store.steampowered.com/search/?publisher=17-BIT'),
('1C Company', 'http://store.steampowered.com/publisher/1C%20Company'),
('1C Publishing EU', 'http://store.steampowered.com/search/?publisher=1C%20Publishing%20EU'),
('1C-777', 'http://store.steampowered.com/search/?publisher=1C-777'),
('1C-SoftClub', 'http://store.steampowered.com/search/?publisher=1C-SoftClub'),
('2 Dawn Studios', 'http://store.steampowered.com/search/?publisher=2%20Dawn%20Studios'),
('22 Cans', 'http://store.steampowered.com/search/?publisher=22%20Cans'),
('24 Caret Games', 'http://store.steampowered.com/search/?publisher=24%20Caret%20Games'),
('2D BOY', 'http://store.steampowered.com/search/?publisher=2D%20BOY%20'),
('2K', 'https://store.steampowered.com/publisher/2K'),
('2K Games', 'http://store.steampowered.com/publisher/2K%20Games'),
('2K Play', 'http://store.steampowered.com/search/?publisher=2K%20Play'),
('2K Sports', 'http://store.steampowered.com/search/?publisher=2K%20Sports'),
('2x2 Games', 'http://store.steampowered.com/search/?publisher=2x2%20Games'),
('2XL Games', 'http://store.steampowered.com/search/?publisher=2XL%20Games'),
('3 Sprockets', 'http://store.steampowered.com/search/?publisher=3%20Sprockets'),
('3000AD', 'http://store.steampowered.com/search/?publisher=3000AD'),
('38 Studios', 'http://store.steampowered.com/search/?publisher=38%20Studios'),
('3909', 'http://store.steampowered.com/search/?publisher=3909'),
('4sdk', 'http://store.steampowered.com/search/?publisher=4sdk'),
('505 Games', 'http://store.steampowered.com/search/?publisher=505%20Games'),
('7Sixty', 'http://store.steampowered.com/search/?publisher=7Sixty'),
('800 North and Digital Ranch', 'http://store.steampowered.com/search/?publisher=800%20North%20and%20Digital%20Ranch'),
('Aartform', 'http://store.steampowered.com/search/?publisher=Aartform'),
('Abbey Games', 'http://store.steampowered.com/search/?publisher=Abbey%20Games'),
('ACD Systems International Inc.', 'http://store.steampowered.com/search/?publisher=ACD%20Systems%20International%20Inc.'),
('ACE Team', 'http://store.steampowered.com/search/?publisher=ACE%20Team'),
('Ackk Studios', 'http://store.steampowered.com/search/?publisher=Ackk%20Studios'),
('Active Gaming Media Inc.', 'http://store.steampowered.com/search/?publisher=Active%20Gaming%20Media%20Inc.'),
('Activision', 'http://store.steampowered.com/publisher/Activision'),
('Activision Value', 'http://store.steampowered.com/search/?publisher=Activision%20Value'),
('Adam Foster', 'http://store.steampowered.com/search/?publisher=Adam%20Foster'),
('Adult Swim Games', 'http://store.steampowered.com/search/?publisher=Adult%20Swim%20Games'),
('Aeria Games', 'http://store.steampowered.com/search/?publisher=Aeria%20Games'),
('Aerosoft GmbH', 'http://store.steampowered.com/search/?publisher=Aerosoft%20GmbH'),
('Agharta Studio', 'http://store.steampowered.com/search/?publisher=Agharta%20Studio'),
('Akella', 'http://store.steampowered.com/publisher/Akella'),
('Alan Edwardes', 'http://store.steampowered.com/search/?publisher=Alan%20Edwardes'),
('Aleksey Abramenko', 'http://store.steampowered.com/search/?publisher=Aleksey%20Abramenko'),
('Alientrap Games Inc', 'http://store.steampowered.com/search/?publisher=Alientrap%20Games%20Inc'),
('Allegorithmic', 'http://store.steampowered.com/search/?publisher=Allegorithmic'),
('Almost Human Games', 'http://store.steampowered.com/search/?publisher=Almost%20Human%20Games'),
('Amanita Design', 'http://store.steampowered.com/search/?publisher=Amanita%20Design'),
('Ambient Design Ltd', 'http://store.steampowered.com/search/?publisher=Ambient%20Design%20Ltd.'),
('AMPLITUDE', 'http://store.steampowered.com/search/?publisher=AMPLITUDE'),
('AMPLITUDE Studios', 'http://store.steampowered.com/search/?publisher=AMPLITUDE%20Studios'),
('Analgesic Productions', 'http://store.steampowered.com/search/?publisher=Analgesic%20Productions'),
('Andrii Vintsevych', 'http://store.steampowered.com/search/?publisher=Andrii%20Vintsevych'),
('Ankama', 'http://store.steampowered.com/search/?publisher=Ankama'),
('Apogee Software', 'http://store.steampowered.com/search/?publisher=Apogee%20Software'),
('Arachnid Games', 'http://store.steampowered.com/search/?publisher=Arachnid%20Games'),
('Arcen Games', 'http://store.steampowered.com/search/?publisher=Arcen%20Games'),
('Arcen Games, LLC', 'http://store.steampowered.com/search/?publisher=Arcen%20Games%2C%20LLC'),
('Archive Entertainment', 'http://store.steampowered.com/search/?publisher=Archive%20Entertainment'),
('Arkane Studios', 'http://store.steampowered.com/search/?publisher=Arkane%20Studios'),
('Array', 'http://store.steampowered.com/search/?publisher=Array'),
('Artery Studios', 'http://store.steampowered.com/search/?publisher=Artery%20Studios'),
('Artifice Studio', 'http://store.steampowered.com/search/?publisher=Artifice%20Studio'),
('Artplant', 'http://store.steampowered.com/search/?publisher=Artplant'),
('Artwaregames Inc.', 'http://store.steampowered.com/search/?publisher=Artwaregames%20Inc.'),
('Aspyr (Mac)', 'https://store.steampowered.com/publisher/Aspyr'),
('Aspyr Media, Inc.', 'http://store.steampowered.com/search/?publisher=Aspyr%20Media%2C%20Inc.'),
('astragon Software GmbH', 'http://store.steampowered.com/search/?publisher=astragon%20Software%20GmbH'),
('Atari', 'http://store.steampowered.com/publisher/Atari'),
('Atari Inc.', 'http://store.steampowered.com/search/?publisher=Atari%20Inc.'),
('Aterdux Entertainment', 'http://store.steampowered.com/search/?publisher=Aterdux%20Entertainment'),
('ATLUS', 'http://store.steampowered.com/search/?publisher=ATLUS'),
('Atlus U.S.A., Inc.', 'http://store.steampowered.com/search/?publisher=Atlus%20U.S.A.%2C%20Inc.'),
('ATLUS USA', 'https://store.steampowered.com/search/?publisher=ATLUS%20USA'),
('ATLUS/ATLUS ONLINE', 'http://store.steampowered.com/search/?publisher=ATLUS%2FATLUS%20ONLINE'),
('Atomic Games', 'http://store.steampowered.com/search/?publisher=Atomic%20Games'),
('Auroch Digital', 'http://store.steampowered.com/search/?publisher=Auroch%20Digital'),
('Aventurine', 'http://store.steampowered.com/search/?publisher=Aventurine'),
('Axis Game Factory', 'http://store.steampowered.com/search/?publisher=Axis%20Game%20Factory'),
('b', 'http://store.steampowered.com/search/?publisher=b'),
('Badland Studio', 'http://store.steampowered.com/search/?publisher=Badland%20Studio'),
('Basilisk Games', 'http://store.steampowered.com/search/?publisher=Basilisk%20Games'),
('BattleGoat Studios', 'http://store.steampowered.com/search/?publisher=BattleGoat%20Studios'),
('BBC Worldwide', 'http://store.steampowered.com/search/?publisher=BBC%20Worldwide'),
('Beatnik Games', 'http://store.steampowered.com/search/?publisher=Beatnik%20Games'),
('Beautifun Games', 'http://store.steampowered.com/search/?publisher=Beautifun%20Games'),
('Ben Prunty Music', 'http://store.steampowered.com/search/?publisher=Ben%20Prunty%20Music'),
('Benjamin Rivers', 'http://store.steampowered.com/search/?publisher=Benjamin%20Rivers'),
('Bethesda Softworks', 'http://store.steampowered.com/publisher/Bethesda%20Softworks'),
('Big Fat Alien', 'http://store.steampowered.com/search/?publisher=Big%20Fat%20Alien'),
('Big Fish Games', 'http://store.steampowered.com/publisher/Big%20Fish%20Games'),
('Big Robot Ltd', 'http://store.steampowered.com/search/?publisher=Big%20Robot%20Ltd'),
('Big Sandwich Games', 'http://store.steampowered.com/search/?publisher=Big%20Sandwich%20Games'),
('BigSims.com', 'http://store.steampowered.com/search/?publisher=BigSims.com'),
('Binary Fortress Software', 'http://store.steampowered.com/search/?publisher=Binary%20Fortress%20Software'),
('Binary Takeover', 'http://store.steampowered.com/search/?publisher=Binary%20Takeover'),
('BioWare Corporation', 'http://store.steampowered.com/search/?publisher=BioWare%20Corporation'),
('Bit Blot, LLC', 'http://store.steampowered.com/search/?publisher=Bit%20Blot%2C%20LLC'),
('BITBOX S.L.', 'http://store.steampowered.com/search/?publisher=BITBOX%20S.L.'),
('bitComposer Games', 'http://store.steampowered.com/publisher/bitComposer%20Games'),
('BitSits Games', 'http://store.steampowered.com/search/?publisher=BitSits%20Games'),
('Bizarre Creations', 'http://store.steampowered.com/search/?publisher=Bizarre%20Creations'),
('Black Forest Games', 'http://store.steampowered.com/search/?publisher=Black%20Forest%20Games'),
('Black Jacket Studios', 'http://store.steampowered.com/search/?publisher=Black%20Jacket%20Studios'),
('Black Maple Games', 'http://store.steampowered.com/search/?publisher=Black%20Maple%20Games'),
('Black Market Games', 'http://store.steampowered.com/search/?publisher=Black%20Market%20Games'),
('Black Pants Studio', 'http://store.steampowered.com/search/?publisher=Black%20Pants%20Studio'),
('Blackcow Studios', 'http://store.steampowered.com/search/?publisher=Blackcow%20Studios'),
('BlackMill Games', 'http://store.steampowered.com/search/?publisher=BlackMill%20Games'),
('Blackpipe', 'http://store.steampowered.com/search/?publisher=Blackpipe'),
('Blackpowder Games', 'http://store.steampowered.com/search/?publisher=Blackpowder%20Games'),
('Blazing Griffin Ltd.', 'http://store.steampowered.com/search/?publisher=Blazing%20Griffin%20Ltd.'),
('Bleank', 'http://store.steampowered.com/search/?publisher=Bleank'),
('Blendo Games', 'http://store.steampowered.com/search/?publisher=Blendo%20Games'),
('Blind Mind Studios', 'http://store.steampowered.com/search/?publisher=Blind%20Mind%20Studios'),
('BlinkWorks Media', 'http://store.steampowered.com/search/?publisher=BlinkWorks%20Media'),
('Blitz 1UP', 'http://store.steampowered.com/search/?publisher=Blitz%201UP'),
('Blitz Arcade 1>UP', 'http://store.steampowered.com/search/?publisher=Blitz%20Arcade%201%3EUP'),
('Blockland LLC', 'http://store.steampowered.com/search/?publisher=Blockland%20LLC'),
('Blue Bottle Games', 'http://store.steampowered.com/search/?publisher=Blue%20Bottle%20Games'),
('BlueGiant Interactive', 'http://store.steampowered.com/search/?publisher=BlueGiant%20Interactive'),
('Blueline Games', 'http://store.steampowered.com/search/?publisher=Blueline%20Games'),
('blurredVision', 'http://store.steampowered.com/search/?publisher=blurredVision'),
('Bohemia Interactive', 'http://store.steampowered.com/publisher/Bohemia%20Interactive'),
('Bold Games', 'http://store.steampowered.com/search/?publisher=Bold%20Games'),
('Boll AG', 'http://store.steampowered.com/search/?publisher=Boll%20AG'),
('Bootsnake Games', 'http://store.steampowered.com/search/?publisher=Bootsnake%20Games'),
('Born Ready Games', 'http://store.steampowered.com/search/?publisher=Born%20Ready%20Games'),
('Born Ready Games Ltd.', 'http://store.steampowered.com/search/?publisher=Born%20Ready%20Games%20Ltd.'),
('Boss Baddie', 'http://store.steampowered.com/search/?publisher=Boss%20Baddie'),
('Bossa Studios', 'http://store.steampowered.com/search/?publisher=Bossa%20Studios'),
('Bounce Entertainment', 'http://store.steampowered.com/search/?publisher=Bounce%20Entertainment%20'),
('Brady Games', 'http://store.steampowered.com/search/?publisher=Brady%20Games'),
('Brain Candy', 'http://store.steampowered.com/search/?publisher=Brain%20Candy'),
('BrainDistrict', 'http://store.steampowered.com/search/?publisher=BrainDistrict'),
('Brandon Brizzi', 'http://store.steampowered.com/search/?publisher=Brandon%20Brizzi'),
('Brawsome', 'http://store.steampowered.com/search/?publisher=Brawsome'),
('Brian Cronin', 'http://store.steampowered.com/search/?publisher=Brian%20Cronin'),
('Broken Rules', 'http://store.steampowered.com/search/?publisher=Broken%20Rules'),
('Cadenza Interactive', 'http://store.steampowered.com/search/?publisher=Cadenza%20Interactive'),
('Cakewalk', 'http://store.steampowered.com/search/?publisher=Cakewalk'),
('Candella Systems Ltd', 'http://store.steampowered.com/search/?publisher=Candella%20Systems%20Ltd'),
('Capcom', 'http://store.steampowered.com/publisher/Capcom'),
('Capcom Co. Ltd', 'http://store.steampowered.com/search/?publisher=Capcom%20Co.%20Ltd'),
('Capcom Entertainment Inc.', 'http://store.steampowered.com/search/?publisher=Capcom%20Entertainment%20Inc.'),
('Capcom U.S.A., Inc.', 'http://store.steampowered.com/search/?publisher=Capcom%20U.S.A.%2C%20Inc.'),
('CAPCOM® ENTERTAINMENT, INC.', 'http://www.capcom.com'),
('Capybara Games', 'http://store.steampowered.com/search/?publisher=Capybara%20Games'),
('Carbon Games', 'http://store.steampowered.com/search/?publisher=Carbon%20Games'),
('Cardboard Computer', 'http://store.steampowered.com/search/?publisher=Cardboard%20Computer'),
('Carlsen Games', 'http://store.steampowered.com/search/?publisher=Carlsen%20Games'),
('Carpe Fulgur LLC', 'http://store.steampowered.com/search/?publisher=Carpe%20Fulgur%20LLC'),
('CCP', 'http://store.steampowered.com/search/?publisher=CCP'),
('CD Projekt RED', 'http://store.steampowered.com/search/?publisher=CD%20Projekt%20RED'),
('cdv Software Entertainment USA / Deepsilver', 'http://store.steampowered.com/search/?publisher=cdv%20Software%20Entertainment%20USA%20%2F%20Deepsilver'),
('Chad Alan Cuddigan', 'http://store.steampowered.com/search/?publisher=Chad%20Alan%20Cuddigan'),
('Chainsawesome Games', 'http://store.steampowered.com/search/?publisher=Chainsawesome%20Games'),
('ChangYou', 'http://store.steampowered.com/search/?publisher=ChangYou'),
('Charlie''s Games', 'http://store.steampowered.com/search/?publisher=Charlie%27s%20Games'),
('Charlies Games', 'http://store.steampowered.com/search/?publisher=Charlies%20Games'),
('Cherry Pop Games', 'http://store.steampowered.com/search/?publisher=Cherry%20Pop%20Games'),
('Chillingo', 'http://store.steampowered.com/search/?publisher=Chillingo'),
('Christine Love', 'http://store.steampowered.com/search/?publisher=Christine%20Love'),
('Chronic Logic', 'http://store.steampowered.com/publisher/Chronic%20Logic/'),
('CI Games', 'http://store.steampowered.com/publisher/CI%20Games'),
('CINEMAX, s.r.o.', 'http://store.steampowered.com/search/?publisher=CINEMAX%2C%20s.r.o.'),
('Cipher Prime Studios', 'http://store.steampowered.com/search/?publisher=Cipher%20Prime%20Studios'),
('Citeremis Inc.', 'http://store.steampowered.com/search/?publisher=Citeremis%20Inc.'),
('City Interactive', 'http://store.steampowered.com/search/?publisher=City%20Interactive'),
('City Interactive S.A.', 'http://store.steampowered.com/publisher/City%20Interactive%20S.A./'),
('CJ Games Global', 'http://store.steampowered.com/search/?publisher=CJ%20Games%20Global'),
('CJ Internet', 'http://store.steampowered.com/search/?publisher=CJ%20Internet'),
('Clear Crown Studios', 'http://store.steampowered.com/search/?publisher=Clear%20Crown%20Studios'),
('Cliffhanger Productions', 'http://store.steampowered.com/search/?publisher=Cliffhanger%20Productions'),
('Cockroach Ink.', 'http://store.steampowered.com/search/?publisher=Cockroach%20Ink.'),
('Code Avarice', 'http://store.steampowered.com/search/?publisher=Code%20Avarice'),
('Code Hatch Corp', 'http://store.steampowered.com/search/?publisher=Code%20Hatch%20Corp'),
('Codebrush', 'http://store.steampowered.com/search/?publisher=Codebrush'),
('Codemasters', 'http://store.steampowered.com/publisher/Codemasters'),
('Coffee Stain Studios', 'http://store.steampowered.com/search/?publisher=Coffee%20Stain%20Studios'),
('CoffeeStainStudios', 'http://store.steampowered.com/search/?publisher=CoffeeStainStudios'),
('Cold Beam Games', 'http://store.steampowered.com/search/?publisher=Cold%20Beam%20Games'),
('Colibri Games', 'http://store.steampowered.com/search/?publisher=Colibri%20Games'),
('Copenhagen Game Productions', 'http://store.steampowered.com/search/?publisher=Copenhagen%20Game%20Productions'),
('Cosmi', 'http://store.steampowered.com/search/?publisher=Cosmi'),
('Crackshell', 'http://store.steampowered.com/search/?publisher=Crackshell'),
('Crankshaft Games', 'http://store.steampowered.com/search/?publisher=Crankshaft%20Games'),
('Crate Entertainment', 'http://store.steampowered.com/search/?publisher=Crate%20Entertainment'),
('Crescent Moon Games', 'http://store.steampowered.com/search/?publisher=Crescent%20Moon%20Games'),
('Crocodile Entertainment', 'http://store.steampowered.com/search/?publisher=Crocodile%20Entertainment'),
('Crunching Koalas', 'http://store.steampowered.com/search/?publisher=Crunching%20Koalas'),
('Crystal Dynamics', 'https://store.steampowered.com/publisher/CrystalDynamics'),
('CSR-Studios', 'http://store.steampowered.com/search/?publisher=CSR-Studios'),
('Curve Studios', 'http://store.steampowered.com/search/?publisher=Curve%20Studios'),
('Cyan Worlds', 'http://store.steampowered.com/search/?publisher=Cyan%20Worlds'),
('Cyanide', 'http://store.steampowered.com/search/?publisher=Cyanide'),
('Cyanide Studio', 'http://store.steampowered.com/search/?publisher=Cyanide%20Studio'),
('CyberSports Ltd', 'http://store.steampowered.com/search/?publisher=CyberSports%20Ltd'),
('D3', 'http://store.steampowered.com/search/?publisher=D3'),
('D3 Publisher', 'http://store.steampowered.com/search/?publisher=D3%20Publisher'),
('D3Publisher', 'http://store.steampowered.com/search/?publisher=D3Publisher'),
('D3Publisher of America, Inc.', 'http://store.steampowered.com/search/?publisher=D3Publisher%20of%20America%2C%20Inc.'),
('Daedalic Entertainment', 'http://store.steampowered.com/search/?publisher=Daedalic%20Entertainment');
INSERT IGNORE INTO publishers (name, website) VALUES
('Daikatana', 'http://store.steampowered.com/search/?publisher=Daikatana'),
('Dark Artz Entertainment', 'http://store.steampowered.com/search/?publisher=Dark%20Artz%20Entertainment'),
('Dark Castle Software', 'http://store.steampowered.com/search/?publisher=Dark%20Castle%20Software'),
('Dark Energy Digital Ltd.', 'http://store.steampowered.com/search/?publisher=Dark%20Energy%20Digital%20Ltd.'),
('Dark Vale Games LLC', 'http://store.steampowered.com/search/?publisher=Dark%20Vale%20Games%20LLC'),
('Dark Water Studios, Ltd.', 'http://store.steampowered.com/search/?publisher=Dark%20Water%20Studios%2C%20Ltd.'),
('DarkGod', 'http://store.steampowered.com/search/?publisher=DarkGod'),
('Data Realms', 'http://store.steampowered.com/search/?publisher=Data%20Realms'),
('David Williamson', 'http://store.steampowered.com/search/?publisher=David%20Williamson'),
('Days of Wonder', 'http://store.steampowered.com/search/?publisher=Days%20of%20Wonder'),
('Dead Mage', 'http://store.steampowered.com/search/?publisher=Dead%20Mage'),
('Dead Shark Triplepunch', 'http://store.steampowered.com/search/?publisher=Dead%20Shark%20Triplepunch'),
('Dedication Games', 'http://store.steampowered.com/search/?publisher=Dedication%20Games'),
('Deep Silver', 'http://store.steampowered.com/publisher/Deep%20Silver'),
('Degica', 'http://store.steampowered.com/search/?publisher=Degica'),
('Dejobaan Games, LLC', 'http://store.steampowered.com/search/?publisher=Dejobaan%20Games%2C%20LLC'),
('Demruth', 'http://store.steampowered.com/search/?publisher=Demruth'),
('Devlover Digital', 'http://store.steampowered.com/search/?publisher=Devlover%20Digital'),
('Devolver Digital', 'http://store.steampowered.com/search/?publisher=Devolver%20Digital'),
('Devolver Digital and Croteam', 'http://store.steampowered.com/search/?publisher=Devolver%20Digital%20and%20Croteam%20'),
('DiezelPower', 'http://store.steampowered.com/search/?publisher=DiezelPower'),
('Digital Eel', 'http://store.steampowered.com/search/?publisher=Digital%20Eel'),
('Digital Extremes', 'http://store.steampowered.com/search/?publisher=Digital%20Extremes'),
('Digital Game Factory', 'http://store.steampowered.com/search/?publisher=Digital%20Game%20Factory'),
('Digital Leisure Inc.', 'http://store.steampowered.com/search/?publisher=Digital%20Leisure%20Inc.'),
('Digital Tribe', 'http://store.steampowered.com/search/?publisher=Digital%20Tribe'),
('Digital Tribes', 'http://store.steampowered.com/search/?publisher=Digital%20Tribes'),
('Dmytry Lavrov', 'http://store.steampowered.com/search/?publisher=Dmytry%20Lavrov'),
('DnS Development', 'http://store.steampowered.com/search/?publisher=DnS%20Development'),
('Doctor Entertainment', 'http://store.steampowered.com/search/?publisher=Doctor%20Entertainment'),
('Double Eleven', 'http://store.steampowered.com/search/?publisher=Double%20Eleven'),
('Double Fine Productions', 'http://store.steampowered.com/search/?publisher=Double%20Fine%20Productions'),
('Doublesix Games', 'http://store.steampowered.com/search/?publisher=Doublesix%20Games'),
('Dream Forge Entertainment, LLC', 'http://store.steampowered.com/search/?publisher=Dream%20Forge%20Entertainment%2C%20LLC'),
('Dreamatrix', 'http://store.steampowered.com/search/?publisher=Dreamatrix'),
('Dreamcatcher Interactive', 'http://store.steampowered.com/search/?publisher=Dreamcatcher%20Interactive'),
('DrinkBox Studios', 'http://store.steampowered.com/search/?publisher=DrinkBox%20Studios'),
('Droqen''s Games', 'http://store.steampowered.com/search/?publisher=Droqen%27s%20Games'),
('DTP Entertainment', 'http://store.steampowered.com/search/?publisher=DTP%20Entertainment'),
('Dvaput', 'http://store.steampowered.com/search/?publisher=Dvaput'),
('Dylan Fitterer', 'http://store.steampowered.com/search/?publisher=Dylan%20Fitterer'),
('Eden Industries', 'http://store.steampowered.com/search/?publisher=Eden%20Industries'),
('Edge of Reality', 'http://store.steampowered.com/search/?publisher=Edge%20of%20Reality'),
('Edmund McMillen', 'http://store.steampowered.com/search/?publisher=Edmund%20McMillen'),
('Edmund McMillen, Florian Himsl', 'http://store.steampowered.com/search/?publisher=Edmund%20McMillen%2C%20Florian%20Himsl'),
('Egosoft', 'http://store.steampowered.com/search/?publisher=Egosoft'),
('Eidos Interactive', 'http://store.steampowered.com/publisher/SQUARE%20ENIX%2C%20Eidos%20Interactive'),
('EightyEightGames', 'http://store.steampowered.com/search/?publisher=EightyEightGames'),
('Elecorn', 'http://store.steampowered.com/search/?publisher=Elecorn'),
('Electronic Arts', 'http://store.steampowered.com/publisher/Electronic%20Arts'),
('Electronic Arts™', 'http://store.steampowered.com/search/?publisher=Electronic%20Arts%E2%84%A2'),
('Empire Interactive', 'http://store.steampowered.com/search/?publisher=Empire%20Interactive'),
('Empires', 'http://store.steampowered.com/search/?publisher=Empires'),
('Empty Clip Studios', 'http://store.steampowered.com/search/?publisher=Empty%20Clip%20Studios'),
('Encore', 'http://store.steampowered.com/search/?publisher=Encore'),
('Endless Loop Studios', 'http://store.steampowered.com/search/?publisher=Endless%20Loop%20Studios'),
('Endlessfluff Games', 'http://store.steampowered.com/search/?publisher=Endlessfluff%20Games'),
('Engient', 'http://store.steampowered.com/search/?publisher=Engient'),
('Enlight Entertainment Europe Ltd.', 'http://store.steampowered.com/search/?publisher=Enlight%20Entertainment%20Europe%20Ltd.'),
('Enlight Software', 'http://store.steampowered.com/search/?publisher=Enlight%20Software'),
('Entheogen Studios LLC', 'http://store.steampowered.com/search/?publisher=Entheogen%20Studios%20LLC'),
('Epic Games, Inc.', 'http://store.steampowered.com/publisher/Epic%20Games%2C%20Inc.'),
('Erik Svedäng', 'http://store.steampowered.com/search/?publisher=Erik%20Sved%C3%A4ng'),
('Eutechnyx', 'http://store.steampowered.com/search/?publisher=Eutechnyx'),
('Evolved Games', 'http://store.steampowered.com/search/?publisher=Evolved%20Games'),
('Exkee', 'http://store.steampowered.com/search/?publisher=Exkee'),
('Exor Studios', 'http://store.steampowered.com/search/?publisher=Exor%20Studios'),
('exosyphen studios', 'http://store.steampowered.com/search/?publisher=exosyphen%20studios'),
('Eyebrow Interactive', 'http://store.steampowered.com/search/?publisher=Eyebrow%20Interactive'),
('Facepalm Games', 'http://store.steampowered.com/search/?publisher=Facepalm%20Games'),
('Facepunch Studios', 'http://store.steampowered.com/search/?publisher=Facepunch%20Studios'),
('FALLEN EARTH, LLC', 'http://store.steampowered.com/search/?publisher=FALLEN%20EARTH%2C%20LLC'),
('FarSight Studios', 'http://store.steampowered.com/search/?publisher=FarSight%20Studios'),
('Fatshark', 'http://store.steampowered.com/search/?publisher=Fatshark'),
('Feral Interactive (Linux)', 'https://store.steampowered.com/publisher/feralinteractive'),
('Feral Interactive (Mac)', 'https://store.steampowered.com/search/?publisher=Feral%20Interactive%20%28Mac%29'),
('Final Boss Entertainment', 'http://store.steampowered.com/search/?publisher=Final%20Boss%20Entertainment'),
('Final Form Games', 'http://store.steampowered.com/search/?publisher=Final%20Form%20Games'),
('Fire hose Games', 'http://store.steampowered.com/search/?publisher=Fire%20hose%20Games'),
('Firefly Studios', 'http://store.steampowered.com/search/?publisher=Firefly%20Studios'),
('Firemint', 'http://store.steampowered.com/search/?publisher=Firemint'),
('FireSky', 'http://store.steampowered.com/search/?publisher=FireSky'),
('Fish Eagle', 'http://store.steampowered.com/search/?publisher=Fish%20Eagle'),
('Fish Factory Games', 'http://store.steampowered.com/search/?publisher=Fish%20Factory%20Games'),
('Flashcube Studios', 'http://store.steampowered.com/search/?publisher=Flashcube%20Studios'),
('Flippfly LLC', 'http://store.steampowered.com/search/?publisher=Flippfly%20LLC'),
('Flying Wild Hog', 'http://store.steampowered.com/search/?publisher=Flying%20Wild%20Hog'),
('Flyleap Studios Pty. Ltd.', 'http://store.steampowered.com/search/?publisher=Flyleap%20Studios%20Pty.%20Ltd.'),
('Focus', 'http://store.steampowered.com/search/?publisher=Focus'),
('Focus Home Interactive', 'http://store.steampowered.com/publisher/Focus%20Home%20Interactive'),
('Forever Entertainment', 'http://store.steampowered.com/search/?publisher=Forever%20Entertainment'),
('Forever Entertainment S. A.', 'http://store.steampowered.com/search/?publisher=Forever%20Entertainment%20S.%20A.'),
('Fox Interactive', 'http://store.steampowered.com/search/?publisher=Fox%20Interactive'),
('Freebird Games', 'http://store.steampowered.com/search/?publisher=Freebird%20Games'),
('Freeze Tag Inc.', 'http://store.steampowered.com/search/?publisher=Freeze%20Tag%20Inc.'),
('Frictional Games', 'http://store.steampowered.com/search/?publisher=Frictional%20Games'),
('Frima', 'http://store.steampowered.com/search/?publisher=Frima'),
('Frima Studio', 'http://store.steampowered.com/search/?publisher=Frima%20Studio'),
('Frogster Interactive Pictures AG', 'http://store.steampowered.com/search/?publisher=Frogster%20Interactive%20Pictures%20AG'),
('Frogwares', 'http://store.steampowered.com/search/?publisher=Frogwares'),
('Frozenbyte', 'http://store.steampowered.com/search/?publisher=Frozenbyte'),
('Fruitbat Factory', 'http://store.steampowered.com/search/?publisher=Fruitbat%20Factory'),
('Full Control', 'http://store.steampowered.com/search/?publisher=Full%20Control'),
('Full Control Studios', 'http://store.steampowered.com/search/?publisher=Full%20Control%20Studios'),
('Funcom', 'http://store.steampowered.com/publisher/Funcom'),
('Funkitron', 'http://store.steampowered.com/search/?publisher=Funkitron'),
('Future Studios', 'http://store.steampowered.com/search/?publisher=Future%20Studios'),
('Future US, Inc.', 'http://store.steampowered.com/search/?publisher=Future%20US%2C%20Inc.'),
('Futuremark', 'http://store.steampowered.com/search/?publisher=Futuremark'),
('Futuremark Games Studio', 'http://store.steampowered.com/search/?publisher=Futuremark%20Games%20Studio'),
('G-Boot Games', 'http://store.steampowered.com/search/?publisher=G-Boot%20Games'),
('Gaijin Entertainment', 'http://store.steampowered.com/search/?publisher=Gaijin%20Entertainment'),
('Gaijin Entertainment Corporation', 'http://store.steampowered.com/search/?publisher=Gaijin%20Entertainment%20Corporation'),
('Gaijin Games', 'http://store.steampowered.com/search/?publisher=Gaijin%20Games'),
('Galactic Cafe', 'http://store.steampowered.com/search/?publisher=Galactic%20Cafe'),
('Game Factory Interactive', 'http://store.steampowered.com/search/?publisher=Game%20Factory%20Interactive'),
('Gamecock Media Group', 'http://store.steampowered.com/publisher/Gamecock%20Media%20Group/'),
('Gameforge 4D GmbH', 'http://store.steampowered.com/search/?publisher=Gameforge 4D GmbH'),
('Gamerizon', 'http://store.steampowered.com/search/?publisher=Gamerizon'),
('Gamersfirst', 'http://store.steampowered.com/search/?publisher=Gamersfirst'),
('Games Faction', 'http://store.steampowered.com/search/?publisher=Games%20Faction'),
('Games Foundry', 'http://store.steampowered.com/search/?publisher=Games%20Foundry%20'),
('Gaslamp Games, Inc.', 'http://store.steampowered.com/search/?publisher=Gaslamp%20Games%2C%20Inc.'),
('Gazillion Entertainment', 'http://store.steampowered.com/search/?publisher=Gazillion%20Entertainment'),
('Genius Products', 'http://store.steampowered.com/search/?publisher=Genius%20Products'),
('Geoff Keighley', 'http://store.steampowered.com/search/?publisher=Geoff%20Keighley'),
('Ghostlight', 'http://store.steampowered.com/search/?publisher=Ghostlight'),
('Giant Army', 'http://store.steampowered.com/search/?publisher=Giant%20Army'),
('Going Loud Studios', 'http://store.steampowered.com/search/?publisher=Going%20Loud%20Studios'),
('Goldhawk Interactive', 'http://store.steampowered.com/search/?publisher=Goldhawk%20Interactive'),
('Gravity Interactive', 'http://store.steampowered.com/search/?publisher=Gravity%20Interactive'),
('Greenheart Games', 'http://store.steampowered.com/search/?publisher=Greenheart%20Games'),
('GrendelGames', 'http://store.steampowered.com/search/?publisher=GrendelGames'),
('Grinding Gear Games', 'http://store.steampowered.com/search/?publisher=Grinding%20Gear%20Games'),
('GSC Game World', 'http://store.steampowered.com/search/?publisher=GSC%20Game%20World'),
('GSC World Publishing', 'http://store.steampowered.com/search/?publisher=GSC%20World%20Publishing'),
('Hanako Games', 'http://store.steampowered.com/search/?publisher=Hanako%20Games'),
('Harebrained Holdings', 'http://store.steampowered.com/search/?publisher=Harebrained%20Holdings'),
('Hassey Enterprises, Inc.', 'http://store.steampowered.com/search/?publisher=Hassey%20Enterprises%2C%20Inc.'),
('Hazardous Software Inc.', 'http://store.steampowered.com/search/?publisher=Hazardous%20Software%20Inc.'),
('HD Publishing', 'http://store.steampowered.com/search/?publisher=HD%20Publishing'),
('Headup Games', 'http://store.steampowered.com/search/?publisher=Headup%20Games'),
('Heatwave Interactive', 'http://store.steampowered.com/search/?publisher=Heatwave%20Interactive'),
('Hello Games', 'http://store.steampowered.com/search/?publisher=Hello%20Games'),
('Hemisphere Games', 'http://store.steampowered.com/search/?publisher=Hemisphere%20Games'),
('Her Interactive', 'http://store.steampowered.com/publisher/Her%20Interactive'),
('Hi-Rez Studios', 'http://store.steampowered.com/search/?publisher=Hi-Rez%20Studios'),
('Hidden Path Entertainment', 'http://store.steampowered.com/search/?publisher=Hidden%20Path%20Entertainment'),
('Hidden Path Entertainment, Inc.', 'http://store.steampowered.com/search/?publisher=Hidden%20Path%20Entertainment%2C%20Inc.'),
('Hidden Valley', 'http://store.steampowered.com/search/?publisher=Hidden%20Valley'),
('Hitbox Team', 'http://store.steampowered.com/search/?publisher=Hitbox%20Team'),
('Hitcents', 'http://store.steampowered.com/search/?publisher=Hitcents'),
('Hothead Games', 'http://store.steampowered.com/search/?publisher=Hothead%20Games'),
('Human Head Studios', 'http://store.steampowered.com/search/?publisher=Human%20Head%20Studios'),
('I-Illusions', 'http://store.steampowered.com/search/?publisher=I-Illusions'),
('Ian Campbell', 'http://store.steampowered.com/search/?publisher=Ian%20Campbell'),
('Ice-pick Lodge', 'http://store.steampowered.com/search/?publisher=Ice-pick%20Lodge'),
('Iceberg Interactive', 'http://store.steampowered.com/search/?publisher=Iceberg%20Interactive'),
('id Software', 'http://store.steampowered.com/publisher/id%20Software'),
('Ignition Entertainment', 'http://store.steampowered.com/search/?publisher=Ignition%20Entertainment'),
('Illwinter Game Design', 'http://store.steampowered.com/search/?publisher=Illwinter%20Game%20Design'),
('Image&Form', 'http://store.steampowered.com/search/?publisher=Image%26Form'),
('Immanitas Entertainment', 'http://store.steampowered.com/search/?publisher=Immanitas%20Entertainment'),
('Impromptu Games', 'http://store.steampowered.com/search/?publisher=Impromptu%20Games'),
('increpare games', 'http://store.steampowered.com/search/?publisher=increpare%20games'),
('Indie Stone Studios', 'http://store.steampowered.com/search/?publisher=Indie%20Stone%20Studios'),
('IndiePub', 'http://store.steampowered.com/search/?publisher=IndiePub'),
('Infernum Productions AG', 'http://store.steampowered.com/search/?publisher=Infernum Productions AG'),
('Inkthirsty', 'http://store.steampowered.com/search/?publisher=Inkthirsty'),
('Inky Mind UK', 'http://store.steampowered.com/search/?publisher=Inky%20Mind%20UK'),
('inner seas', 'http://store.steampowered.com/search/?publisher=inner%20seas'),
('Instinct Software Ltd.', 'http://store.steampowered.com/search/?publisher=Instinct%20Software%20Ltd.'),
('Interceptor Entertainment', 'http://store.steampowered.com/search/?publisher=Interceptor%20Entertainment'),
('Interdimensional Games Inc', 'http://store.steampowered.com/search/?publisher=Interdimensional%20Games%20Inc'),
('Interplay', 'http://store.steampowered.com/search/?publisher=Interplay'),
('Interplay Inc.', 'http://store.steampowered.com/publisher/Interplay%20Inc.'),
('InterWave Studios', 'http://store.steampowered.com/search/?publisher=InterWave%20Studios'),
('Introversion', 'http://store.steampowered.com/search/?publisher=Introversion'),
('Introversion Software', 'http://store.steampowered.com/search/?publisher=Introversion%20Software'),
('Inventive Dingo', 'http://store.steampowered.com/search/?publisher=Inventive%20Dingo'),
('inXile Entertainment', 'http://store.steampowered.com/search/?publisher=inXile%20Entertainment'),
('inXile Entertainment, inc.', 'http://store.steampowered.com/search/?publisher=inXile%20Entertainment%2C%20inc.'),
('IonFX Studios', 'http://store.steampowered.com/search/?publisher=IonFX%20Studios'),
('IPACS', 'http://store.steampowered.com/search/?publisher=IPACS'),
('iPi Soft', 'http://store.steampowered.com/search/?publisher=iPi%20Soft%20'),
('iPi Soft LLC', 'http://store.steampowered.com/search/?publisher=iPi%20Soft%20LLC'),
('Iron Galaxy Studios', 'http://store.steampowered.com/search/?publisher=Iron%20Galaxy%20Studios'),
('Iron Tower Studio', 'http://store.steampowered.com/search/?publisher=Iron%20Tower%20Studio'),
('ISOTX', 'http://store.steampowered.com/search/?publisher=ISOTX'),
('iWin', 'http://store.steampowered.com/publisher/iWin'),
('Jackbox Games, Inc.', 'http://store.steampowered.com/search/?publisher=Jackbox%20Games%2C%20Inc.'),
('Jagex', 'http://store.steampowered.com/search/?publisher=Jagex'),
('Jason Rohrer', 'http://store.steampowered.com/search/?publisher=Jason%20Rohrer'),
('Jet Set Games', 'http://store.steampowered.com/search/?publisher=Jet%20Set%20Games'),
('Jigxor', 'http://store.steampowered.com/search/?publisher=Jigxor'),
('Joakim Sandberg', 'http://store.steampowered.com/search/?publisher=Joakim%20Sandberg'),
('JoWooD Entertainment, DreamCatcher', 'http://store.steampowered.com/publisher/JoWooD%20Entertainment%2C%20DreamCatcher/'),
('JoWood Productions, Dreamcatcher', 'http://store.steampowered.com/search/?publisher=JoWood%20Productions%2C%20Dreamcatcher'),
('Just a Game', 'http://store.steampowered.com/search/?publisher=Just%20a%20Game'),
('Just A Game GmbH', 'http://store.steampowered.com/search/?publisher=Just%20A%20Game%20GmbH');
INSERT IGNORE INTO publishers (name, website) VALUES
('Kabam', 'http://store.steampowered.com/search/?publisher=Kabam'),
('Kalypso Media', 'http://store.steampowered.com/search/?publisher=Kalypso%20Media'),
('Kalypso Media Digital', 'http://store.steampowered.com/publisher/Kalypso%20Media%20Digital'),
('Kalypso Media Digital Ltd', 'http://store.steampowered.com/search/?publisher=Kalypso%20Media%20Digital%20Ltd'),
('Karateka LLC', 'http://store.steampowered.com/search/?publisher=Karateka%20LLC'),
('Keen Software House', 'http://store.steampowered.com/search/?publisher=Keen%20Software%20House'),
('Kerberos', 'http://store.steampowered.com/search/?publisher=Kerberos'),
('Killhouse Games', 'http://store.steampowered.com/search/?publisher=Killhouse%20Games'),
('King Art Games', 'http://store.steampowered.com/search/?publisher=King%20Art%20Games'),
('KISS ltd', 'http://store.steampowered.com/search/?publisher=KISS%20ltd'),
('Kiz Studios', 'http://store.steampowered.com/search/?publisher=Kiz%20Studios'),
('Klei Entertainment', 'http://store.steampowered.com/search/?publisher=Klei%20Entertainment'),
('Kloonigames', 'http://store.steampowered.com/search/?publisher=Kloonigames'),
('Koch Media', 'http://store.steampowered.com/search/?publisher=Koch%20Media'),
('KochMedia', 'http://store.steampowered.com/search/?publisher=KochMedia'),
('KOG Games', 'http://store.steampowered.com/search/?publisher=KOG%20Games'),
('Konami Digital Entertainement GmbH', 'http://store.steampowered.com/search/?publisher=Konami%20Digital%20Entertainement%20GmbH'),
('Konami Digital Entertainment', 'http://store.steampowered.com/search/?publisher=Konami%20Digital%20Entertainment'),
('Konami Digital Entertainment Co., Ltd', 'http://store.steampowered.com/search/?publisher=Konami%20Digital%20Entertainment%20Co.%2C%20Ltd'),
('Konami Digital Entertainment GmbH', 'http://store.steampowered.com/search/?publisher=Konami%20Digital%20Entertainment%20GmbH'),
('Konami Digital Entertainment Inc.', 'http://store.steampowered.com/search/?publisher=Konami%20Digital%20Entertainment%20Inc.'),
('Konami Digital Entertainment, Inc.', 'http://store.steampowered.com/publisher/Konami%20Digital%20Entertainment%2C%20Inc.'),
('Kot in Action Creative Artel', 'http://store.steampowered.com/search/?publisher=Kot%20in%20Action%20Creative%20Artel'),
('KranX Productions', 'http://store.steampowered.com/search/?publisher=KranX%20Productions'),
('Kreatoriet AB', 'http://store.steampowered.com/search/?publisher=Kreatoriet%20AB'),
('Krystian Majewski', 'http://store.steampowered.com/search/?publisher=Krystian%20Majewski'),
('Kunos Simulazioni', 'http://store.steampowered.com/search/?publisher=Kunos%20Simulazioni'),
('Kyle Pulver', 'http://store.steampowered.com/search/?publisher=Kyle%20Pulver'),
('Lace Mamba Digital', 'http://store.steampowered.com/search/?publisher=Lace%20Mamba%20Digital'),
('Larian Studios', 'http://store.steampowered.com/search/?publisher=Larian%20Studios'),
('Last Day of Work', 'http://store.steampowered.com/search/?publisher=Last%20Day%20of%20Work'),
('Lawrence Russell', 'http://store.steampowered.com/search/?publisher=Lawrence%20Russell'),
('Layernet', 'http://store.steampowered.com/search/?publisher=Layernet'),
('LEGO Systems, Inc.', 'http://store.steampowered.com/search/?publisher=LEGO%20Systems%2C%20Inc.'),
('Leon Brothers', 'http://store.steampowered.com/search/?publisher=Leon%20Brothers'),
('Level Up Labs', 'http://store.steampowered.com/search/?publisher=Level%20Up%20Labs'),
('Lever Games', 'http://store.steampowered.com/search/?publisher=Lever%20Games'),
('Libredia', 'http://store.steampowered.com/search/?publisher=Libredia'),
('Linden Lab', 'http://store.steampowered.com/search/?publisher=Linden%20Lab'),
('Little Orbit', 'http://store.steampowered.com/search/?publisher=Little%20Orbit'),
('Llamasoft LTD', 'http://store.steampowered.com/search/?publisher=Llamasoft%20LTD'),
('Lo-Fi Games', 'http://store.steampowered.com/search/?publisher=Lo-Fi%20Games'),
('LoadComplete', 'http://store.steampowered.com/search/?publisher=LoadComplete'),
('Longbow Games', 'http://store.steampowered.com/search/?publisher=Longbow%20Games'),
('LucasArts', 'http://store.steampowered.com/publisher/LucasArts'),
('Lucky Frame', 'http://store.steampowered.com/search/?publisher=Lucky%20Frame'),
('Ludochip', 'http://store.steampowered.com/search/?publisher=Ludochip'),
('LudoCraft Ltd.', 'http://store.steampowered.com/search/?publisher=LudoCraft%20Ltd.'),
('Ludosity', 'http://store.steampowered.com/search/?publisher=Ludosity'),
('Ludosity Interactive', 'http://store.steampowered.com/search/?publisher=Ludosity%20Interactive'),
('Lunar Giant Studios', 'http://store.steampowered.com/search/?publisher=Lunar%20Giant%20Studios'),
('Lupus Studios', 'http://store.steampowered.com/search/?publisher=Lupus%20Studios'),
('M2H', 'http://store.steampowered.com/search/?publisher=M2H'),
('Mad Catz', 'http://store.steampowered.com/search/?publisher=Mad%20Catz'),
('MadMan Theory Games', 'http://store.steampowered.com/search/?publisher=MadMan%20Theory%20Games'),
('Magical Time Bean', 'http://store.steampowered.com/search/?publisher=Magical%20Time%20Bean'),
('MAGIX AG', 'http://store.steampowered.com/search/?publisher=MAGIX%20AG'),
('Majesco', 'http://store.steampowered.com/search/?publisher=Majesco'),
('Makivision Games', 'http://store.steampowered.com/search/?publisher=Makivision%20Games'),
('Manic Game Studios', 'http://store.steampowered.com/search/?publisher=Manic%20Game%20Studios'),
('MAQL', 'http://store.steampowered.com/search/?publisher=MAQL'),
('March Entertainment', 'http://store.steampowered.com/search/?publisher=March%20Entertainment'),
('Mark Healey', 'http://store.steampowered.com/search/?publisher=Mark%20Healey'),
('Mastertronic', 'http://store.steampowered.com/search/?publisher=Mastertronic'),
('Matrix Games/GMX Media', 'http://store.steampowered.com/search/?publisher=Matrix%20Games%2FGMX%20Media'),
('Matthew C Cohen', 'http://store.steampowered.com/search/?publisher=Matthew%20C%20Cohen'),
('Maxistentialism', 'http://store.steampowered.com/search/?publisher=Maxistentialism'),
('Merge Games', 'http://store.steampowered.com/search/?publisher=Merge%20Games'),
('Meridian4', 'http://store.steampowered.com/publisher/Meridian4'),
('Mezmer Games', 'http://store.steampowered.com/search/?publisher=Mezmer%20Games'),
('Michael Todd Games', 'http://store.steampowered.com/search/?publisher=Michael%20Todd%20Games'),
('Microsoft Game Studios', 'http://store.steampowered.com/search/?publisher=Microsoft%20Game%20Studios'),
('Microsoft Games Studios', 'http://store.steampowered.com/search/?publisher=Microsoft%20Games%20Studios'),
('Microsoft Studios', 'http://store.steampowered.com/search/?publisher=Microsoft%20Studios'),
('Midnight City', 'http://store.steampowered.com/search/?publisher=Midnight%20City'),
('Midway', 'http://store.steampowered.com/search/?publisher=Midway'),
('mif2000', 'http://store.steampowered.com/search/?publisher=mif2000'),
('Might and Delight', 'http://store.steampowered.com/search/?publisher=Might%20and%20Delight'),
('Mike Bithell', 'http://store.steampowered.com/search/?publisher=Mike%20Bithell'),
('Mindscape', 'http://store.steampowered.com/search/?publisher=Mindscape'),
('Mindstorm Studios', 'http://store.steampowered.com/search/?publisher=Mindstorm%20Studios'),
('Miniclip.com', 'http://store.steampowered.com/search/?publisher=Miniclip.com'),
('MinMax Games Ltd.', 'http://store.steampowered.com/search/?publisher=MinMax%20Games%20Ltd.'),
('Minor Key Games', 'http://store.steampowered.com/search/?publisher=Minor%20Key%20Games'),
('Minority Media', 'http://store.steampowered.com/search/?publisher=Minority%20Media'),
('Misfits Attic', 'http://store.steampowered.com/search/?publisher=Misfits%20Attic'),
('Mixamo', 'http://store.steampowered.com/search/?publisher=Mixamo'),
('Mixed In Key', 'http://store.steampowered.com/search/?publisher=Mixed%20In%20Key'),
('Mode 7', 'http://store.steampowered.com/search/?publisher=Mode%207'),
('Monochrome LLC', 'http://store.steampowered.com/search/?publisher=Monochrome%20LLC'),
('Monte Cristo', 'http://store.steampowered.com/search/?publisher=Monte%20Cristo'),
('Moonpod', 'http://store.steampowered.com/search/?publisher=Moonpod'),
('Moonshark, Inc.', 'http://store.steampowered.com/search/?publisher=Moonshark%2C%20Inc.'),
('Mossmouth', 'http://store.steampowered.com/search/?publisher=Mossmouth'),
('Mousechief', 'http://store.steampowered.com/search/?publisher=Mousechief'),
('MumboJumbo', 'http://store.steampowered.com/publisher/MumboJumbo'),
('Murudai', 'http://store.steampowered.com/search/?publisher=Murudai'),
('Muse Games', 'http://store.steampowered.com/search/?publisher=Muse%20Games'),
('Muzzy Lane Software', 'http://store.steampowered.com/search/?publisher=Muzzy%20Lane%20Software'),
('Mystic Box', 'http://store.steampowered.com/search/?publisher=Mystic%20Box'),
('N3V Games', 'http://store.steampowered.com/search/?publisher=N3V%20Games'),
('N3VRF41L Publishing Pty. Ltd.', 'http://store.steampowered.com/search/?publisher=N3VRF41L%20Publishing%20Pty.%20Ltd.'),
('Naked Sky Entertainment', 'http://store.steampowered.com/search/?publisher=Naked%20Sky%20Entertainment'),
('Namco Bandai', 'http://store.steampowered.com/search/?publisher=Namco%20Bandai'),
('Namco Bandai Games', 'http://store.steampowered.com/publisher/Namco%20Bandai%20Games'),
('Namco Networks America, Inc.', 'http://store.steampowered.com/search/?publisher=Namco%20Networks%20America%2C%20Inc.'),
('NASA', 'http://store.steampowered.com/search/?publisher=NASA'),
('NCsoft', 'http://store.steampowered.com/publisher/NCsoft/'),
('ND Games', 'http://store.steampowered.com/search/?publisher=ND%20Games'),
('ND Games, bitComposer', 'http://store.steampowered.com/search/?publisher=ND%20Games%2C%20bitComposer'),
('Near Enough Games', 'http://store.steampowered.com/search/?publisher=Near%20Enough%20Games'),
('Nekki GmbH', 'http://store.steampowered.com/search/?publisher=Nekki%20GmbH'),
('Neko Entertainment', 'http://store.steampowered.com/search/?publisher=Neko%20Entertainment'),
('Nemesys Games', 'http://store.steampowered.com/search/?publisher=Nemesys%20Games'),
('Nemesys Team Studio', 'http://store.steampowered.com/search/?publisher=Nemesys%20Team%20Studio'),
('NeoCoreGames', 'http://store.steampowered.com/search/?publisher=NeoCoreGames'),
('Nevercenter Ltd. Co.', 'http://store.steampowered.com/search/?publisher=Nevercenter%20Ltd.%20Co.'),
('Nevigo GMBH', 'http://store.steampowered.com/search/?publisher=Nevigo%20GMBH'),
('New Star Games', 'http://store.steampowered.com/search/?publisher=New%20Star%20Games'),
('New Star Games Ltd', 'http://store.steampowered.com/search/?publisher=New%20Star%20Games%20Ltd'),
('New World Interactive', 'http://store.steampowered.com/search/?publisher=New%20World%20Interactive'),
('Nexon America Inc.', 'http://store.steampowered.com/publisher/Nexon%20America%20Inc.'),
('NGD Studios', 'http://store.steampowered.com/search/?publisher=NGD%20Studios'),
('Nicalis', 'http://store.steampowered.com/search/?publisher=Nicalis'),
('Nicolas Games', 'http://store.steampowered.com/search/?publisher=Nicolas%20Games'),
('Night Dive Studios', 'http://store.steampowered.com/search/?publisher=Night%20Dive%20Studios'),
('Nimblebit', 'http://store.steampowered.com/search/?publisher=Nimblebit'),
('Nimbly Games', 'http://store.steampowered.com/search/?publisher=Nimbly%20Games'),
('ninagamers', 'http://store.steampowered.com/search/?publisher=ninagamers'),
('NinjaBee', 'http://store.steampowered.com/search/?publisher=NinjaBee'),
('NinjaBee.com', 'http://store.steampowered.com/search/?publisher=NinjaBee.com'),
('NIS America', 'http://store.steampowered.com/search/?publisher=NIS%20America'),
('Nival', 'http://store.steampowered.com/search/?publisher=Nival'),
('Nocturnal works', 'http://store.steampowered.com/search/?publisher=Nocturnal%20works'),
('Nomad Games Limited', 'http://store.steampowered.com/search/?publisher=Nomad%20Games%20Limited'),
('None', 'http://store.steampowered.com/search/?publisher=None'),
('Nordic Games', 'http://store.steampowered.com/publisher/Nordic%20Games'),
('North of Earth', 'http://store.steampowered.com/search/?publisher=North%20of%20Earth'),
('Northway Games', 'http://store.steampowered.com/search/?publisher=Northway%20Games'),
('Noumenon Games', 'http://store.steampowered.com/search/?publisher=Noumenon%20Games'),
('NovaLogic', 'http://store.steampowered.com/publisher/NovaLogic'),
('Number None', 'http://store.steampowered.com/search/?publisher=Number%20None'),
('Nunchuck Games', 'http://store.steampowered.com/search/?publisher=Nunchuck%20Games'),
('Nyu Media', 'http://store.steampowered.com/search/?publisher=Nyu%20Media'),
('Oddworld Inhabitants', 'http://store.steampowered.com/search/?publisher=Oddworld%20Inhabitants'),
('Ohm Force', 'http://store.steampowered.com/search/?publisher=Ohm%20Force'),
('Okugi Studio', 'http://store.steampowered.com/search/?publisher=Okugi%20Studio'),
('Okugi Sudio', 'http://store.steampowered.com/search/?publisher=Okugi%20Sudio'),
('Omni Systems', 'http://store.steampowered.com/search/?publisher=Omni%20Systems%20'),
('OneBigGame', 'http://store.steampowered.com/search/?publisher=OneBigGame'),
('Online Warmongers Group Inc.', 'http://store.steampowered.com/search/?publisher=Online%20Warmongers%20Group%20Inc.'),
('OP Productions', 'http://store.steampowered.com/search/?publisher=OP%20Productions'),
('ORiGO GAMES', 'http://store.steampowered.com/search/?publisher=ORiGO%20GAMES'),
('Out of the Park Developments', 'http://store.steampowered.com/search/?publisher=Out%20of%20the%20Park%20Developments'),
('Over The Top Games', 'http://store.steampowered.com/search/?publisher=Over%20The%20Top%20Games'),
('Owlchemy Labs', 'http://store.steampowered.com/search/?publisher=Owlchemy%20Labs'),
('Oxeye Game Studio', 'http://store.steampowered.com/search/?publisher=Oxeye%20Game%20Studio'),
('P2 Games', 'http://store.steampowered.com/search/?publisher=P2%20Games'),
('Paleo Entertainment', 'http://store.steampowered.com/search/?publisher=Paleo%20Entertainment'),
('Pantera Entertainment', 'http://store.steampowered.com/search/?publisher=Pantera%20Entertainment'),
('Panzar', 'http://store.steampowered.com/search/?publisher=Panzar'),
('Paradox Development Studio', 'http://store.steampowered.com/search/?publisher=Paradox%20Development%20Studio'),
('Paradox Interactive', 'http://store.steampowered.com/publisher/Paradox%20Interactive'),
('Paramount Digital Entertainment', 'http://store.steampowered.com/search/?publisher=Paramount%20Digital%20Entertainment'),
('Penny Arcade, Inc.', 'http://store.steampowered.com/search/?publisher=Penny%20Arcade%2C%20Inc.'),
('Perfect World', 'http://store.steampowered.com/search/?publisher=Perfect%20World'),
('Perfect World Entertainment', 'http://store.steampowered.com/publisher/Perfect%20World%20Entertainment'),
('Perpetual FX Creative', 'http://store.steampowered.com/search/?publisher=Perpetual%20FX%20Creative'),
('Peter Brinson and Kurosh ValaNejad', 'http://store.steampowered.com/search/?publisher=Peter%20Brinson%20and%20Kurosh%20ValaNejad'),
('Petroglyph', 'http://store.steampowered.com/search/?publisher=Petroglyph'),
('Petroglyph Games', 'http://store.steampowered.com/search/?publisher=Petroglyph%20Games'),
('Phantom EFX', 'http://store.steampowered.com/search/?publisher=Phantom%20EFX'),
('Phoenix Online Studios', 'http://store.steampowered.com/search/?publisher=Phoenix%20Online%20Studios'),
('Phosphor Games', 'http://store.steampowered.com/search/?publisher=Phosphor%20Games'),
('Phr00t''s Software', 'http://store.steampowered.com/search/?publisher=Phr00t%27s%20Software'),
('Pilgway', 'http://store.steampowered.com/search/?publisher=Pilgway'),
('Pixelante Game Studios', 'http://store.steampowered.com/search/?publisher=Pixelante%20Game%20Studios'),
('Playbrains', 'http://store.steampowered.com/search/?publisher=Playbrains'),
('Playdead', 'http://store.steampowered.com/search/?publisher=Playdead'),
('PlayFirst', 'http://store.steampowered.com/publisher/PlayFirst'),
('Playrix Entertainment', 'http://store.steampowered.com/search/?publisher=Playrix%20Entertainment'),
('Plug In Digital', 'http://store.steampowered.com/search/?publisher=Plug%20In%20Digital'),
('Pocketwatch Games', 'http://store.steampowered.com/search/?publisher=Pocketwatch%20Games'),
('Polytron', 'http://store.steampowered.com/search/?publisher=Polytron'),
('Pom Pom Games', 'http://store.steampowered.com/search/?publisher=Pom%20Pom%20Games'),
('PomPom Games', 'http://store.steampowered.com/search/?publisher=PomPom%20Games'),
('PopCap', 'http://store.steampowered.com/search/?publisher=PopCap'),
('PopCap Games, Inc.', 'http://store.steampowered.com/publisher/PopCap%20Games%2C%20Inc.'),
('Positech', 'http://store.steampowered.com/search/?publisher=Positech'),
('Positech Games', 'http://store.steampowered.com/search/?publisher=Positech%20Games'),
('Prima Games', 'http://store.steampowered.com/publisher/Prima%20Games'),
('Primagames', 'http://store.steampowered.com/search/?publisher=Primagames'),
('Puny Human Games', 'http://store.steampowered.com/search/?publisher=Puny%20Human%20Games'),
('Puppy Games', 'http://store.steampowered.com/search/?publisher=Puppy%20Games'),
('Puppy Punch Productions', 'http://store.steampowered.com/search/?publisher=Puppy%20Punch%20Productions'),
('PVKII Team', 'http://store.steampowered.com/search/?publisher=PVKII%20Team'),
('Q Entertainment Inc.', 'http://store.steampowered.com/search/?publisher=Q%20Entertainment%20Inc.'),
('Q-Games, Ltd.', 'http://store.steampowered.com/search/?publisher=Q-Games%2C%20Ltd.'),
('QCF Design', 'http://store.steampowered.com/search/?publisher=QCF%20Design'),
('Quadro Delta', 'http://store.steampowered.com/search/?publisher=Quadro%20Delta');
INSERT IGNORE INTO publishers (name, website) VALUES
('RaceRoom Entertainment AG', 'http://store.steampowered.com/search/?publisher=RaceRoom%20Entertainment%20AG'),
('Radial Games', 'http://store.steampowered.com/search/?publisher=Radial%20Games'),
('Ragequit Corporation', 'http://store.steampowered.com/search/?publisher=Ragequit%20Corporation'),
('Ragtag Studio', 'http://store.steampowered.com/search/?publisher=Ragtag%20Studio'),
('Rails Simulator Development', 'http://store.steampowered.com/search/?publisher=Rails%20Simulator%20Development'),
('RailSimulator.com', 'http://store.steampowered.com/publisher/RailSimulator.com'),
('Rain Games', 'http://store.steampowered.com/search/?publisher=Rain%20Games'),
('Ratloop', 'http://store.steampowered.com/search/?publisher=Ratloop'),
('Re-Logic', 'http://store.steampowered.com/search/?publisher=Re-Logic'),
('React Games', 'http://store.steampowered.com/search/?publisher=React%20Games'),
('Realtime Worlds, LTD', 'http://store.steampowered.com/search/?publisher=Realtime%20Worlds%2C%20LTD'),
('Rebellion', 'http://store.steampowered.com/search/?publisher=Rebellion'),
('Recoil Games', 'http://store.steampowered.com/search/?publisher=Recoil%20Games'),
('Red Barrels', 'http://store.steampowered.com/search/?publisher=Red%20Barrels'),
('Red Redemption', 'http://store.steampowered.com/search/?publisher=Red%20Redemption'),
('Red Rocket Games', 'http://store.steampowered.com/search/?publisher=Red%20Rocket%20Games'),
('RedLynx Ltd.', 'http://store.steampowered.com/search/?publisher=RedLynx%20Ltd.'),
('Reflexive Entertainment', 'http://store.steampowered.com/search/?publisher=Reflexive%20Entertainment'),
('Relentless Software', 'http://store.steampowered.com/search/?publisher=Relentless%20Software'),
('Remedy Entertainment', 'http://store.steampowered.com/search/?publisher=Remedy%20Entertainment'),
('Remedy Entertainment Ltd.', 'http://store.steampowered.com/search/?publisher=Remedy%20Entertainment%20Ltd.'),
('Renegade Kid', 'http://store.steampowered.com/search/?publisher=Renegade%20Kid'),
('Replay Games', 'http://store.steampowered.com/search/?publisher=Replay%20Games'),
('Reptile Games', 'http://store.steampowered.com/search/?publisher=Reptile%20Games'),
('Retro Affect', 'http://store.steampowered.com/search/?publisher=Retro%20Affect'),
('Reverb Publishing', 'http://store.steampowered.com/search/?publisher=Reverb%20Publishing'),
('Reverie World Studios, INC', 'http://store.steampowered.com/search/?publisher=Reverie%20World%20Studios%2C%20INC'),
('Revolution Software Ltd', 'http://store.steampowered.com/search/?publisher=Revolution%20Software%20Ltd'),
('RichMakeGame', 'http://store.steampowered.com/search/?publisher=RichMakeGame'),
('Ripstone', 'http://store.steampowered.com/search/?publisher=Ripstone'),
('Ripstone LTD.', 'http://store.steampowered.com/search/?publisher=Ripstone%20LTD.'),
('Rising Star Games', 'http://store.steampowered.com/search/?publisher=Rising%20Star%20Games'),
('Ritual Entertainment', 'http://store.steampowered.com/search/?publisher=Ritual%20Entertainment'),
('Robot Entertainment', 'http://store.steampowered.com/search/?publisher=Robot%20Entertainment'),
('Robot Loves Kitty', 'http://store.steampowered.com/search/?publisher=Robot%20Loves%20Kitty'),
('Robotronic Games', 'http://store.steampowered.com/search/?publisher=Robotronic%20Games'),
('Rock Hippo Productions', 'http://store.steampowered.com/search/?publisher=Rock%20Hippo%20Productions'),
('Rocket Bear Games', 'http://store.steampowered.com/search/?publisher=Rocket%20Bear%20Games'),
('Rockin Android', 'http://store.steampowered.com/search/?publisher=Rockin%20Android'),
('Rockin'' Android', 'http://store.steampowered.com/search/?publisher=Rockin%27%20Android'),
('Rockstar Games', 'http://store.steampowered.com/publisher/Rockstar%20Games'),
('Roman Syrovatka', 'http://store.steampowered.com/search/?publisher=Roman%20Syrovatka'),
('rondomedia Marketing & Vertriebs GmbH', 'http://store.steampowered.com/search/?publisher=rondomedia%20Marketing%20%26%20Vertriebs%20GmbH'),
('Ronimo Games', 'http://store.steampowered.com/search/?publisher=Ronimo%20Games'),
('Rovio Entertainment Ltd', 'http://store.steampowered.com/search/?publisher=Rovio%20Entertainment%20Ltd'),
('Rovio Stars', 'http://store.steampowered.com/search/?publisher=Rovio%20Stars'),
('RuneStorm', 'http://store.steampowered.com/search/?publisher=RuneStorm'),
('Runic Games', 'http://store.steampowered.com/search/?publisher=Runic%20Games'),
('Running With Scissors', 'http://store.steampowered.com/search/?publisher=Running%20With%20Scissors'),
('S2 Games, LLC', 'http://store.steampowered.com/search/?publisher=S2%20Games%2C%20LLC'),
('Sabi Games', 'http://store.steampowered.com/search/?publisher=Sabi%20Games'),
('Saibot Studios', 'http://store.steampowered.com/search/?publisher=Saibot%20Studios'),
('SaintXi', 'http://store.steampowered.com/search/?publisher=SaintXi'),
('Sakari Games', 'http://store.steampowered.com/search/?publisher=Sakari%20Games'),
('Sakari Indie', 'http://store.steampowered.com/search/?publisher=Sakari%20Indie'),
('Sandlot Games', 'http://store.steampowered.com/publisher/Sandlot%20Games'),
('Sandswept Studios', 'http://store.steampowered.com/search/?publisher=Sandswept%20Studios'),
('Santa Ragione', 'http://store.steampowered.com/search/?publisher=Santa%20Ragione'),
('Sauropod Studio', 'http://store.steampowered.com/search/?publisher=Sauropod%20Studio'),
('Scirra', 'http://store.steampowered.com/search/?publisher=Scirra'),
('Screen 7', 'http://store.steampowered.com/search/?publisher=Screen%207'),
('Screw Attack Entertainment', 'http://store.steampowered.com/search/?publisher=Screw%20Attack%20Entertainment'),
('Screwfly', 'http://store.steampowered.com/search/?publisher=Screwfly'),
('SCS Software', 'http://store.steampowered.com/search/?publisher=SCS%20Software'),
('Seamless Entertainment', 'http://store.steampowered.com/search/?publisher=Seamless%20Entertainment'),
('Secret Base', 'http://store.steampowered.com/search/?publisher=Secret%20Base'),
('Secret Exit Ltd.', 'http://store.steampowered.com/search/?publisher=Secret%20Exit%20Ltd.'),
('SEGA', 'http://store.steampowered.com/publisher/SEGA'),
('Serious Brothers', 'http://store.steampowered.com/search/?publisher=Serious%20Brothers'),
('ShadowShifters', 'http://store.steampowered.com/search/?publisher=ShadowShifters'),
('Shaven Puppy Ltd', 'http://store.steampowered.com/search/?publisher=Shaven%20Puppy%20Ltd'),
('Shawn McGrath', 'http://store.steampowered.com/search/?publisher=Shawn%20McGrath'),
('Shiro Games', 'http://store.steampowered.com/search/?publisher=Shiro%20Games'),
('Shorebound Studios', 'http://store.steampowered.com/search/?publisher=Shorebound%20Studios'),
('Shovsoft', 'http://store.steampowered.com/search/?publisher=Shovsoft'),
('Sidhe', 'http://store.steampowered.com/search/?publisher=Sidhe'),
('Sidhe Interactive', 'http://store.steampowered.com/search/?publisher=Sidhe%20Interactive'),
('Sigma Team Inc.', 'http://store.steampowered.com/search/?publisher=Sigma%20Team%20Inc.'),
('Silver Sphere Studios', 'http://store.steampowered.com/search/?publisher=Silver%20Sphere%20Studios'),
('SimBin', 'http://store.steampowered.com/search/?publisher=SimBin'),
('Sixense', 'http://store.steampowered.com/search/?publisher=Sixense'),
('Sixense Entertainment', 'http://store.steampowered.com/search/?publisher=Sixense%20Entertainment'),
('Size Five Games', 'http://store.steampowered.com/search/?publisher=Size%20Five%20Games'),
('Sklarlight Presents', 'http://store.steampowered.com/search/?publisher=Sklarlight%20Presents'),
('Skygoblin', 'http://store.steampowered.com/search/?publisher=Skygoblin'),
('Slam', 'http://store.steampowered.com/search/?publisher=Slam'),
('Smashball Labs LLC', 'http://store.steampowered.com/search/?publisher=Smashball%20Labs%20LLC'),
('Smestorp Limited', 'http://store.steampowered.com/search/?publisher=Smestorp%20Limited'),
('SMP', 'http://store.steampowered.com/search/?publisher=SMP'),
('Smudged Cat Games Ltd', 'http://store.steampowered.com/search/?publisher=Smudged%20Cat%20Games%20Ltd'),
('SNK Playmore', 'http://store.steampowered.com/search/?publisher=SNK%20Playmore'),
('Snowbird Games', 'http://store.steampowered.com/search/?publisher=Snowbird%20Games'),
('Soldak Entertainment', 'http://store.steampowered.com/search/?publisher=Soldak%20Entertainment'),
('Soldak Entertainment, Inc.', 'http://store.steampowered.com/search/?publisher=Soldak%20Entertainment%2C%20Inc.'),
('Songquito UG', 'http://store.steampowered.com/search/?publisher=Songquito%20UG'),
('Sonic Boom Games', 'http://store.steampowered.com/search/?publisher=Sonic%20Boom%20Games'),
('Sony Online Entertainment', 'http://store.steampowered.com/publisher/Sony%20Online%20Entertainment'),
('Sony Online Entertainment, LLC.', 'http://store.steampowered.com/search/?publisher=Sony%20Online%20Entertainment%2C%20LLC.'),
('Sos Mikolaj Kaminski', 'http://store.steampowered.com/search/?publisher=Sos%20Mikolaj%20Kaminski'),
('Soulid Studio', 'http://store.steampowered.com/search/?publisher=Soulid%20Studio'),
('Source Studio Ltd.', 'http://store.steampowered.com/search/?publisher=Source%20Studio%20Ltd.'),
('SouthPeak Games', 'http://store.steampowered.com/publisher/SouthPeak%20Games/'),
('Space Budgie', 'http://store.steampowered.com/search/?publisher=Space%20Budgie'),
('Spaces of Play', 'http://store.steampowered.com/search/?publisher=Spaces%20of%20Play'),
('sparsevector', 'http://store.steampowered.com/search/?publisher=sparsevector'),
('Spicy Horse', 'http://store.steampowered.com/search/?publisher=Spicy%20Horse'),
('Spiderweb Software', 'http://store.steampowered.com/search/?publisher=Spiderweb%20Software'),
('SpikySnail', 'http://store.steampowered.com/search/?publisher=SpikySnail'),
('Spiral Game Studios', 'http://store.steampowered.com/search/?publisher=Spiral%20Game%20Studios'),
('Spooky Squid Games', 'http://store.steampowered.com/search/?publisher=Spooky%20Squid%20Games'),
('Spooky Squid Games Inc.', 'http://store.steampowered.com/search/?publisher=Spooky%20Squid%20Games%20Inc.'),
('Spotkin', 'http://store.steampowered.com/search/?publisher=Spotkin'),
('Spry Fox LLC', 'http://store.steampowered.com/search/?publisher=Spry%20Fox%20LLC'),
('Squad', 'http://store.steampowered.com/search/?publisher=Squad'),
('square', 'http://store.steampowered.com/search/?publisher=square'),
('SQUARE ENIX', 'http://store.steampowered.com/publisher/SQUARE%20ENIX%2C%20Eidos%20Interactive'),
('Squid In A Box Ltd', 'http://store.steampowered.com/search/?publisher=Squid%20In%20A%20Box%20Ltd'),
('Stardock', 'http://store.steampowered.com/search/?publisher=Stardock'),
('Stardock Entertainment', 'http://store.steampowered.com/publisher/Stardock%20Entertainment'),
('StarQuail Games', 'http://store.steampowered.com/search/?publisher=StarQuail%20Games'),
('StarWraith 3D Games LLC', 'http://store.steampowered.com/search/?publisher=StarWraith%203D%20Games%20LLC'),
('State of Play Games', 'http://store.steampowered.com/search/?publisher=State%20of%20Play%20Games'),
('Stickmen Studios', 'http://store.steampowered.com/search/?publisher=Stickmen%20Studios'),
('Stoic Studio', 'http://store.steampowered.com/search/?publisher=Stoic%20Studio'),
('Stone Blade Entertainment', 'http://store.steampowered.com/search/?publisher=Stone%20Blade%20Entertainment'),
('Stout Games', 'http://store.steampowered.com/search/?publisher=Stout%20Games'),
('Strategy First', 'http://store.steampowered.com/publisher/Strategy%20First'),
('Strategy First Inc.', 'http://store.steampowered.com/search/?publisher=Strategy%20First%20Inc.'),
('Streum On Studio', 'http://store.steampowered.com/search/?publisher=Streum%20On%20Studio'),
('Stygian Software', 'http://store.steampowered.com/search/?publisher=Stygian%20Software'),
('Subatomic Studios LLC', 'http://store.steampowered.com/search/?publisher=Subatomic%20Studios%20LLC'),
('Subset Games', 'http://store.steampowered.com/search/?publisher=Subset%20Games'),
('Subsoap', 'http://store.steampowered.com/search/?publisher=Subsoap'),
('Subterranean Games', 'http://store.steampowered.com/search/?publisher=Subterranean%20Games'),
('Superflat Games', 'http://store.steampowered.com/search/?publisher=Superflat%20Games'),
('SuperVillain Studios', 'http://store.steampowered.com/search/?publisher=SuperVillain%20Studios'),
('Surprise Attack', 'http://store.steampowered.com/search/?publisher=Surprise%20Attack'),
('Suspicious Developments', 'http://store.steampowered.com/search/?publisher=Suspicious%20Developments'),
('Suspicious Developments Ltd', 'http://store.steampowered.com/search/?publisher=Suspicious%20Developments%20Ltd'),
('Swing Swing Submarine', 'http://store.steampowered.com/search/?publisher=Swing%20Swing%20Submarine'),
('Sytexis', 'http://store.steampowered.com/search/?publisher=Sytexis'),
('Take Two Interactive', 'http://store.steampowered.com/search/?publisher=Take%20Two%20Interactive'),
('Tale of Tales', 'http://store.steampowered.com/search/?publisher=Tale%20of%20Tales'),
('TAO', 'http://store.steampowered.com/search/?publisher=TAO'),
('TASCAM PROFESSIONAL SOFTWARE', 'http://store.steampowered.com/search/?publisher=TASCAM%20PROFESSIONAL%20SOFTWARE'),
('Tate Multimedia', 'http://store.steampowered.com/search/?publisher=Tate%20Multimedia'),
('Team Psykskallar', 'http://store.steampowered.com/search/?publisher=Team%20Psykskallar'),
('Team17 Digital Ltd', 'http://store.steampowered.com/publisher/Team17%20Digital%20Ltd'),
('Team17 Software Ltd.', 'http://store.steampowered.com/publisher/Team17%20Software%20Ltd.'),
('Techland', 'http://store.steampowered.com/search/?publisher=Techland'),
('Telltale Games', 'http://store.steampowered.com/publisher/Telltale%20Games/'),
('Teotl Studios', 'http://store.steampowered.com/search/?publisher=Teotl%20Studios'),
('Terry Cavanagh', 'http://store.steampowered.com/search/?publisher=Terry%20Cavanagh'),
('The Behemoth', 'http://store.steampowered.com/search/?publisher=The%20Behemoth'),
('The Binary Mill', 'http://store.steampowered.com/search/?publisher=The%20Binary%20Mill'),
('The Fighter Collection', 'http://store.steampowered.com/search/?publisher=The%20Fighter%20Collection'),
('The Foundry', 'http://store.steampowered.com/search/?publisher=The%20Foundry'),
('The Fullbright Company', 'http://store.steampowered.com/search/?publisher=The%20Fullbright%20Company'),
('The Fun Pimps Entertainment LLC', 'http://store.steampowered.com/search/?publisher=The%20Fun%20Pimps%20Entertainment%20LLC'),
('The Games Company', 'http://store.steampowered.com/search/?publisher=The%20Games%20Company'),
('The Men Who Wear Many Hats', 'http://store.steampowered.com/search/?publisher=The%20Men%20Who%20Wear%20Many%20Hats'),
('The Quantum Astrophysicists Guild', 'http://store.steampowered.com/search/?publisher=The%20Quantum%20Astrophysicists%20Guild'),
('The Writer Zone', 'http://store.steampowered.com/search/?publisher=The%20Writer%20Zone'),
('thechineseroom', 'http://store.steampowered.com/search/?publisher=thechineseroom'),
('Thinking Studios', 'http://store.steampowered.com/search/?publisher=Thinking%20Studios'),
('THQ', 'http://store.steampowered.com/publisher/THQ'),
('Three Donkeys LLC', 'http://store.steampowered.com/search/?publisher=Three%20Donkeys%20LLC'),
('Three Gates', 'http://store.steampowered.com/search/?publisher=Three%20Gates'),
('Three Rings', 'http://store.steampowered.com/search/?publisher=Three%20Rings'),
('Three Sprockets', 'http://store.steampowered.com/search/?publisher=Three%20Sprockets%20'),
('Tiger Style', 'http://store.steampowered.com/search/?publisher=Tiger%20Style'),
('Tilted Mill Entertainment, Inc.', 'http://store.steampowered.com/publisher/Tilted%20Mill%20Entertainment%2C%20Inc.'),
('TimeGate Studios', 'http://store.steampowered.com/search/?publisher=TimeGate%20Studios'),
('tinyBuild', 'http://store.steampowered.com/search/?publisher=tinyBuild'),
('TIPFIND PTY LTD ATF PD DISTRIBUTION TRUST', 'http://store.steampowered.com/search/?publisher=TIPFIND%20PTY%20LTD%20ATF%20PD%20DISTRIBUTION%20TRUST'),
('Tomkorp Computer Solutions Inc.', 'http://store.steampowered.com/search/?publisher=Tomkorp%20Computer%20Solutions%20Inc.'),
('Tomorrow Corporation', 'http://store.steampowered.com/search/?publisher=Tomorrow Corporation'),
('Topware', 'http://store.steampowered.com/search/?publisher=Topware'),
('Topware Interactive', 'http://store.steampowered.com/publisher/Topware%20Interactive'),
('Torn Banner Studios', 'http://store.steampowered.com/search/?publisher=Torn%20Banner%20Studios'),
('Total Eclipse', 'http://store.steampowered.com/search/?publisher=Total%20Eclipse'),
('Toxic Games', 'http://store.steampowered.com/search/?publisher=Toxic%20Games'),
('Transhuman', 'http://store.steampowered.com/search/?publisher=Transhuman'),
('Trapdoor', 'http://store.steampowered.com/search/?publisher=Trapdoor'),
('Treexy', 'http://store.steampowered.com/search/?publisher=Treexy'),
('Trendy Entertainment', 'http://store.steampowered.com/search/?publisher=Trendy%20Entertainment'),
('Tribute Games', 'http://store.steampowered.com/search/?publisher=Tribute%20Games'),
('Trion Worlds', 'http://store.steampowered.com/search/?publisher=Trion%20Worlds'),
('Triple.B.Titles', 'http://store.steampowered.com/search/?publisher=Triple.B.Titles'),
('Tripwire Interactive', 'http://store.steampowered.com/search/?publisher=Tripwire%20Interactive'),
('Triumph Studios', 'http://store.steampowered.com/search/?publisher=Triumph%20Studios'),
('Turtle Cream', 'http://store.steampowered.com/search/?publisher=Turtle%20Cream'),
('Turtle Sandbox', 'http://store.steampowered.com/search/?publisher=Turtle%20Sandbox'),
('TWELVE', 'http://store.steampowered.com/search/?publisher=TWELVE'),
('Twisted Pixel Games', 'http://store.steampowered.com/search/?publisher=Twisted%20Pixel%20Games'),
('Twisted Tree', 'http://store.steampowered.com/search/?publisher=Twisted%20Tree'),
('Two Tribes', 'http://store.steampowered.com/search/?publisher=Two%20Tribes'),
('U.S. Army', 'http://store.steampowered.com/search/?publisher=U.S.%20Army'),
('Uber Entertainment', 'http://store.steampowered.com/search/?publisher=Uber%20Entertainment'),
('Ubisoft', 'http://store.steampowered.com/publisher/Ubisoft');
INSERT IGNORE INTO publishers (name, website) VALUES
('Unigine Corp.', 'http://store.steampowered.com/search/?publisher=Unigine%20Corp.'),
('Unigine LLC.', 'http://store.steampowered.com/search/?publisher=Unigine%20LLC.'),
('United Independent Entertainment', 'http://store.steampowered.com/search/?publisher=United%20Independent%20Entertainment'),
('United Independent Entertainment GmbH', 'http://store.steampowered.com/search/?publisher=United%20Independent%20Entertainment%20GmbH'),
('United Soft Media', 'http://store.steampowered.com/search/?publisher=United%20Soft%20Media'),
('Unknown Worlds Entertainment', 'http://store.steampowered.com/search/?publisher=Unknown%20Worlds%20Entertainment'),
('UTV Ignition Entertainment', 'http://store.steampowered.com/search/?publisher=UTV%20Ignition%20Entertainment'),
('ValuSoft', 'http://store.steampowered.com/search/?publisher=ValuSoft'),
('Valve', 'http://store.steampowered.com/publisher/Valve'),
('Vanguard Entertainment Group', 'http://store.steampowered.com/search/?publisher=Vanguard%20Entertainment%20Group'),
('VBlank', 'http://store.steampowered.com/search/?publisher=VBlank'),
('Vectorpark, Inc.', 'http://store.steampowered.com/search/?publisher=Vectorpark%2C%20Inc.'),
('Versus Evil', 'http://store.steampowered.com/search/?publisher=Versus%20Evil'),
('Vertigo Gaming', 'http://store.steampowered.com/search/?publisher=Vertigo%20Gaming'),
('Viva Media', 'http://store.steampowered.com/publisher/Viva%20Media'),
('VivaMedia', 'http://store.steampowered.com/search/?publisher=VivaMedia'),
('Vlambeer', 'http://store.steampowered.com/search/?publisher=Vlambeer'),
('Vogster Entertainment', 'http://store.steampowered.com/search/?publisher=Vogster%20Entertainment'),
('Wadjet Eye', 'http://store.steampowered.com/search/?publisher=Wadjet%20Eye'),
('Wadjet Eye Games', 'http://store.steampowered.com/search/?publisher=Wadjet%20Eye%20Games'),
('Wales Interactive', 'http://store.steampowered.com/search/?publisher=Wales%20Interactive'),
('Wargaming.net', 'http://store.steampowered.com/search/?publisher=Wargaming.net'),
('Warner Bros. Interactive Entertainment', 'http://store.steampowered.com/publisher/Warner%20Bros.%20Interactive%20Entertainment'),
('WB Games', 'http://store.steampowered.com/publisher/WB%20Games/'),
('Webzen', 'http://store.steampowered.com/search/?publisher=Webzen'),
('While True Fork', 'http://store.steampowered.com/search/?publisher=While%20True%20Fork'),
('White Rabbit Interactive', 'http://store.steampowered.com/search/?publisher=White%20Rabbit%20Interactive'),
('Wild Games Studio', 'http://store.steampowered.com/search/?publisher=Wild%20Games%20Studio'),
('WildTangent', 'http://store.steampowered.com/search/?publisher=WildTangent'),
('Wizards of the Coast', 'http://store.steampowered.com/search/?publisher=Wizards%20of%20the%20Coast'),
('Wizards of the Coast LLC', 'http://store.steampowered.com/search/?publisher=Wizards%20of%20the%20Coast%20LLC'),
('Wolfire', 'http://store.steampowered.com/search/?publisher=Wolfire'),
('Wolfire Games', 'http://store.steampowered.com/search/?publisher=Wolfire%20Games'),
('WXP Games, LLC', 'http://store.steampowered.com/search/?publisher=WXP%20Games%2C%20LLC'),
('Xibalba Studios', 'http://store.steampowered.com/search/?publisher=Xibalba%20Studios'),
('XSEED', 'http://store.steampowered.com/search/?publisher=XSEED'),
('YeaBoing', 'http://store.steampowered.com/search/?publisher=YeaBoing'),
('Yeti Trunk', 'http://store.steampowered.com/search/?publisher=Yeti%20Trunk'),
('Youdagames', 'http://store.steampowered.com/search/?publisher=Youdagames'),
('YouNeedABudget.com', 'http://store.steampowered.com/search/?publisher=YouNeedABudget.com'),
('Young Horses Inc', 'http://store.steampowered.com/search/?publisher=Young%20Horses%20Inc'),
('YoYo Games Ltd.', 'http://store.steampowered.com/search/?publisher=YoYo%20Games%20Ltd.'),
('Yullaby', 'http://store.steampowered.com/search/?publisher=Yullaby'),
('Zachtronics', 'http://store.steampowered.com/search/?publisher=Zachtronics'),
('Zachtronics Industries', 'http://store.steampowered.com/search/?publisher=Zachtronics%20Industries'),
('Zaratustra Productions', 'http://store.steampowered.com/search/?publisher=Zaratustra%20Productions'),
('Zeboyd Games', 'http://store.steampowered.com/search/?publisher=Zeboyd%20Games'),
('Zen Studios', 'http://store.steampowered.com/search/?publisher=Zen%20Studios'),
('Zeptolab UK Limited', 'http://store.steampowered.com/search/?publisher=Zeptolab%20UK%20Limited'),
('Zero Point Software', 'http://store.steampowered.com/search/?publisher=Zero%20Point%20Software'),
('Zero Rock Entertainment', 'http://store.steampowered.com/search/?publisher=Zero%20Rock%20Entertainment'),
('Zeroscale', 'http://store.steampowered.com/search/?publisher=Zeroscale'),
('Zombie Cow Studios', 'http://store.steampowered.com/search/?publisher=Zombie%20Cow%20Studios'),
('Zoo Publishing Inc.', 'http://store.steampowered.com/search/?publisher=Zoo%20Publishing%20Inc.'),
('ZoopTEK', 'http://store.steampowered.com/search/?publisher=ZoopTEK'),
('Zynga', 'http://store.steampowered.com/search/?publisher=Zynga');

-- CMS developer list (store_developers has no unique key, so only add missing names)
INSERT INTO store_developers (name, website_url) SELECT '.dat', 'http://store.steampowered.com/search/?developer=.dat' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='.dat');
INSERT INTO store_developers (name, website_url) SELECT '11 bit studios', 'http://store.steampowered.com/search/?developer=11%20bit%20studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='11 bit studios');
INSERT INTO store_developers (name, website_url) SELECT '14° East', 'http://store.steampowered.com/search/?developer=14%C2%B0%20East' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='14° East');
INSERT INTO store_developers (name, website_url) SELECT '17-BIT', 'http://store.steampowered.com/search/?developer=17-BIT' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='17-BIT');
INSERT INTO store_developers (name, website_url) SELECT '1C', 'http://store.steampowered.com/search/?developer=1C' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='1C');
INSERT INTO store_developers (name, website_url) SELECT '1C Company', 'http://store.steampowered.com/search/?developer=1C%20Company' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='1C Company');
INSERT INTO store_developers (name, website_url) SELECT '1C-Avalon', 'http://store.steampowered.com/search/?developer=1C-Avalon' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='1C-Avalon');
INSERT INTO store_developers (name, website_url) SELECT '1C-SoftClub', 'http://store.steampowered.com/search/?developer=1C-SoftClub' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='1C-SoftClub');
INSERT INTO store_developers (name, website_url) SELECT '1C: Maddox Games', 'http://store.steampowered.com/search/?developer=1C%3A%20Maddox%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='1C: Maddox Games');
INSERT INTO store_developers (name, website_url) SELECT '1C:InoCo', 'http://store.steampowered.com/search/?developer=1C%3AInoCo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='1C:InoCo');
INSERT INTO store_developers (name, website_url) SELECT '1C:Maddox Games', 'http://store.steampowered.com/search/?developer=1C%3AMaddox%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='1C:Maddox Games');
INSERT INTO store_developers (name, website_url) SELECT '2 Dawn Studios', 'http://store.steampowered.com/search/?developer=2%20Dawn%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2 Dawn Studios');
INSERT INTO store_developers (name, website_url) SELECT '24 Caret Games', 'http://store.steampowered.com/search/?developer=24%20Caret%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='24 Caret Games');
INSERT INTO store_developers (name, website_url) SELECT '2chums', 'http://store.steampowered.com/search/?developer=2chums' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2chums');
INSERT INTO store_developers (name, website_url) SELECT '2D BOY', 'http://store.steampowered.com/search/?developer=2D%20BOY%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2D BOY');
INSERT INTO store_developers (name, website_url) SELECT '2DArray', 'http://store.steampowered.com/search/?developer=2DArray' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2DArray');
INSERT INTO store_developers (name, website_url) SELECT '2DEngine.com', 'http://store.steampowered.com/search/?developer=2DEngine.com' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2DEngine.com');
INSERT INTO store_developers (name, website_url) SELECT '2K Australia', 'http://store.steampowered.com/search/?developer=2K%20Australia' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2K Australia');
INSERT INTO store_developers (name, website_url) SELECT '2K Boston', 'http://store.steampowered.com/search/?developer=2K%20Boston' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2K Boston');
INSERT INTO store_developers (name, website_url) SELECT '2K China', 'http://store.steampowered.com/search/?developer=2K%20China' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2K China');
INSERT INTO store_developers (name, website_url) SELECT '2K Czech', 'http://store.steampowered.com/search/?developer=2K%20Czech' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2K Czech');
INSERT INTO store_developers (name, website_url) SELECT '2K Marin', 'http://store.steampowered.com/search/?developer=2K%20Marin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2K Marin');
INSERT INTO store_developers (name, website_url) SELECT '2K Sports', 'http://store.steampowered.com/search/?developer=2K%20Sports' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2K Sports');
INSERT INTO store_developers (name, website_url) SELECT '2x2 Games', 'http://store.steampowered.com/search/?developer=2x2%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2x2 Games');
INSERT INTO store_developers (name, website_url) SELECT '2XL Games', 'http://store.steampowered.com/search/?developer=2XL%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='2XL Games');
INSERT INTO store_developers (name, website_url) SELECT '3 Sprockets Pty Ltd', 'http://store.steampowered.com/search/?developer=3%20Sprockets%20Pty%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='3 Sprockets Pty Ltd');
INSERT INTO store_developers (name, website_url) SELECT '3000AD', 'http://store.steampowered.com/search/?developer=3000AD' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='3000AD');
INSERT INTO store_developers (name, website_url) SELECT '38 Studios', 'http://store.steampowered.com/search/?developer=38%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='38 Studios');
INSERT INTO store_developers (name, website_url) SELECT '3909', 'http://store.steampowered.com/search/?developer=3909' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='3909');
INSERT INTO store_developers (name, website_url) SELECT '3A Games', 'http://store.steampowered.com/search/?developer=3A%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='3A Games');
INSERT INTO store_developers (name, website_url) SELECT '3D Realms', 'http://store.steampowered.com/search/?developer=3D%20Realms' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='3D Realms');
INSERT INTO store_developers (name, website_url) SELECT '3DTrains', 'http://store.steampowered.com/search/?developer=3DTrains' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='3DTrains');
INSERT INTO store_developers (name, website_url) SELECT '4 Head Studios', 'http://store.steampowered.com/search/?developer=4%20Head%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='4 Head Studios');
INSERT INTO store_developers (name, website_url) SELECT '49 Games', 'http://store.steampowered.com/search/?developer=49%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='49 Games');
INSERT INTO store_developers (name, website_url) SELECT '4A Games', 'http://store.steampowered.com/search/?developer=4A%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='4A Games');
INSERT INTO store_developers (name, website_url) SELECT '4Head Studios', 'http://store.steampowered.com/search/?developer=4Head%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='4Head Studios');
INSERT INTO store_developers (name, website_url) SELECT '4sdk', 'http://store.steampowered.com/search/?developer=4sdk' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='4sdk');
INSERT INTO store_developers (name, website_url) SELECT '5 Ants', 'http://store.steampowered.com/search/?developer=5%20Ants' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='5 Ants');
INSERT INTO store_developers (name, website_url) SELECT '505 Games', 'http://store.steampowered.com/search/?developer=505%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='505 Games');
INSERT INTO store_developers (name, website_url) SELECT '5th Cell Media', 'http://store.steampowered.com/search/?developer=5th%20Cell%20Media' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='5th Cell Media');
INSERT INTO store_developers (name, website_url) SELECT '773', 'http://store.steampowered.com/search/?developer=773' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='773');
INSERT INTO store_developers (name, website_url) SELECT '777 Studios', 'http://store.steampowered.com/search/?developer=777%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='777 Studios');
INSERT INTO store_developers (name, website_url) SELECT '800 North and Digital Ranch', 'http://store.steampowered.com/search/?developer=800%20North%20and%20Digital%20Ranch' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='800 North and Digital Ranch');
INSERT INTO store_developers (name, website_url) SELECT '8monkey Labs', 'http://store.steampowered.com/search/?developer=8monkey%20Labs' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='8monkey Labs');
INSERT INTO store_developers (name, website_url) SELECT '8th Floor Games', 'http://store.steampowered.com/search/?developer=8th%20Floor%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='8th Floor Games');
INSERT INTO store_developers (name, website_url) SELECT '][ Games Inc', 'http://store.steampowered.com/search/?developer=%5D%5B%20Games%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='][ Games Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Aartform', 'http://store.steampowered.com/search/?developer=Aartform' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aartform');
INSERT INTO store_developers (name, website_url) SELECT 'Abbey Games', 'http://store.steampowered.com/search/?developer=Abbey%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Abbey Games');
INSERT INTO store_developers (name, website_url) SELECT 'Absolutist Ltd.', 'http://store.steampowered.com/search/?developer=Absolutist%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Absolutist Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Abstraction Games', 'http://store.steampowered.com/search/?developer=Abstraction%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Abstraction Games');
INSERT INTO store_developers (name, website_url) SELECT 'Acclaim Studios Teeside', 'http://store.steampowered.com/search/?developer=Acclaim%20Studios%20Teeside' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Acclaim Studios Teeside');
INSERT INTO store_developers (name, website_url) SELECT 'ACD Systems International Inc.', 'http://store.steampowered.com/search/?developer=ACD%20Systems%20International%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ACD Systems International Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'ACE Team', 'http://store.steampowered.com/search/?developer=ACE%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ACE Team');
INSERT INTO store_developers (name, website_url) SELECT 'Ackk Studios', 'http://store.steampowered.com/search/?developer=Ackk%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ackk Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Acony', 'http://store.steampowered.com/search/?developer=Acony' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Acony');
INSERT INTO store_developers (name, website_url) SELECT 'ACONY Games', 'http://store.steampowered.com/search/?developer=ACONY%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ACONY Games');
INSERT INTO store_developers (name, website_url) SELECT 'Acquire', 'http://store.steampowered.com/search/?developer=Acquire' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Acquire');
INSERT INTO store_developers (name, website_url) SELECT 'ACQUIRE Corp.', 'http://store.steampowered.com/search/?developer=ACQUIRE%20Corp.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ACQUIRE Corp.');
INSERT INTO store_developers (name, website_url) SELECT 'Actalogic', 'http://store.steampowered.com/search/?developer=Actalogic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Actalogic');
INSERT INTO store_developers (name, website_url) SELECT 'Action Forms', 'http://store.steampowered.com/search/?developer=Action%20Forms' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Action Forms');
INSERT INTO store_developers (name, website_url) SELECT 'Action Half-Life Team', 'http://store.steampowered.com/search/?developer=Action%20Half-Life%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Action Half-Life Team');
INSERT INTO store_developers (name, website_url) SELECT 'Adam Foster', 'http://store.steampowered.com/search/?developer=Adam%20Foster' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Adam Foster');
INSERT INTO store_developers (name, website_url) SELECT 'Adrenaline Gamer', 'http://store.steampowered.com/search/?developer=Adrenaline%20Gamer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Adrenaline Gamer');
INSERT INTO store_developers (name, website_url) SELECT 'Ageod', 'http://store.steampowered.com/search/?developer=Ageod' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ageod');
INSERT INTO store_developers (name, website_url) SELECT 'Agharta Studio', 'http://store.steampowered.com/search/?developer=Agharta%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Agharta Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Airtight Games', 'http://store.steampowered.com/search/?developer=Airtight%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Airtight Games');
INSERT INTO store_developers (name, website_url) SELECT 'Akella', 'http://store.steampowered.com/search/?developer=Akella' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Akella');
INSERT INTO store_developers (name, website_url) SELECT 'Alan Edwardes', 'http://store.steampowered.com/search/?developer=Alan%20Edwardes' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Alan Edwardes');
INSERT INTO store_developers (name, website_url) SELECT 'Alawar', 'http://store.steampowered.com/search/?developer=Alawar' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Alawar');
INSERT INTO store_developers (name, website_url) SELECT 'Aleksey Abramenko', 'http://store.steampowered.com/search/?developer=Aleksey%20Abramenko' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aleksey Abramenko');
INSERT INTO store_developers (name, website_url) SELECT 'Alexander Bruce', 'http://store.steampowered.com/search/?developer=Alexander%20Bruce' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Alexander Bruce');
INSERT INTO store_developers (name, website_url) SELECT 'Alexander Poysky', 'http://store.steampowered.com/search/?developer=Alexander%20Poysky' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Alexander Poysky');
INSERT INTO store_developers (name, website_url) SELECT 'Alexey Bokulev / Snowbird Games', 'http://store.steampowered.com/search/?developer=Alexey%20Bokulev%20%2F%20Snowbird%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Alexey Bokulev / Snowbird Games');
INSERT INTO store_developers (name, website_url) SELECT 'Aliasworlds Entertainment', 'http://store.steampowered.com/search/?developer=Aliasworlds%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aliasworlds Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Alientrap Games Inc', 'http://store.steampowered.com/search/?developer=Alientrap%20Games%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Alientrap Games Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Alkemi', 'http://store.steampowered.com/search/?developer=Alkemi' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Alkemi');
INSERT INTO store_developers (name, website_url) SELECT 'All Aboard', 'http://store.steampowered.com/search/?developer=All%20Aboard' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='All Aboard');
INSERT INTO store_developers (name, website_url) SELECT 'AllAboard', 'http://store.steampowered.com/search/?developer=AllAboard' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='AllAboard');
INSERT INTO store_developers (name, website_url) SELECT 'Allegorithmic', 'http://store.steampowered.com/search/?developer=Allegorithmic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Allegorithmic');
INSERT INTO store_developers (name, website_url) SELECT 'Allgraf', 'http://store.steampowered.com/search/?developer=Allgraf' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Allgraf');
INSERT INTO store_developers (name, website_url) SELECT 'Almost Human Games', 'http://store.steampowered.com/search/?developer=Almost%20Human%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Almost Human Games');
INSERT INTO store_developers (name, website_url) SELECT 'ALTAR Games', 'http://store.steampowered.com/search/?developer=ALTAR%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ALTAR Games');
INSERT INTO store_developers (name, website_url) SELECT 'Amanita Design', 'http://store.steampowered.com/search/?developer=Amanita%20Design' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Amanita Design');
INSERT INTO store_developers (name, website_url) SELECT 'Ambient Design Ltd.', 'http://store.steampowered.com/search/?developer=Ambient%20Design%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ambient Design Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'AMPLITUDE Studios', 'http://store.steampowered.com/search/?developer=AMPLITUDE%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='AMPLITUDE Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Andrew Morrish', 'http://store.steampowered.com/search/?developer=Andrew%20Morrish' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Andrew Morrish');
INSERT INTO store_developers (name, website_url) SELECT 'Andrii Vintsevych', 'http://store.steampowered.com/search/?developer=Andrii%20Vintsevych' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Andrii Vintsevych');
INSERT INTO store_developers (name, website_url) SELECT 'Animation Arts', 'http://store.steampowered.com/search/?developer=Animation%20Arts' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Animation Arts');
INSERT INTO store_developers (name, website_url) SELECT 'Ankama Play', 'http://store.steampowered.com/search/?developer=Ankama%20Play' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ankama Play');
INSERT INTO store_developers (name, website_url) SELECT 'Anuman', 'http://store.steampowered.com/search/?developer=Anuman' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Anuman');
INSERT INTO store_developers (name, website_url) SELECT 'Anuman / Microids', 'http://store.steampowered.com/search/?developer=Anuman%20%2F%20Microids' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Anuman / Microids');
INSERT INTO store_developers (name, website_url) SELECT 'Apus Software', 'http://store.steampowered.com/search/?developer=Apus%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Apus Software');
INSERT INTO store_developers (name, website_url) SELECT 'Arachnid Games', 'http://store.steampowered.com/search/?developer=Arachnid%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Arachnid Games');
INSERT INTO store_developers (name, website_url) SELECT 'Arcen Games, LLC', 'http://store.steampowered.com/search/?developer=Arcen%20Games%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Arcen Games, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Archive Entertainment', 'http://store.steampowered.com/search/?developer=Archive%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Archive Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'ArenaNet®', 'http://store.steampowered.com/search/?developer=ArenaNet%C2%AE' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ArenaNet®');
INSERT INTO store_developers (name, website_url) SELECT 'Arise', 'http://store.steampowered.com/search/?developer=Arise' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Arise');
INSERT INTO store_developers (name, website_url) SELECT 'Arkane Studios', 'http://store.steampowered.com/search/?developer=Arkane%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Arkane Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Arkavi Studios', 'http://store.steampowered.com/search/?developer=Arkavi%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Arkavi Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Arkedo', 'http://store.steampowered.com/search/?developer=Arkedo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Arkedo');
INSERT INTO store_developers (name, website_url) SELECT 'Armstrong Powerhouse', 'http://store.steampowered.com/search/?developer=Armstrong%20Powerhouse' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Armstrong Powerhouse');
INSERT INTO store_developers (name, website_url) SELECT 'Army Game Studio', 'http://store.steampowered.com/search/?developer=Army%20Game%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Army Game Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Arrowhead Game Studios', 'http://store.steampowered.com/search/?developer=Arrowhead%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Arrowhead Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Artech Studios', 'http://store.steampowered.com/search/?developer=Artech%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Artech Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Artematica Entertainment', 'http://store.steampowered.com/search/?developer=Artematica%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Artematica Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Artery Studios', 'http://store.steampowered.com/search/?developer=Artery%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Artery Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Artifice Studio', 'http://store.steampowered.com/search/?developer=Artifice%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Artifice Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Artificial Mind', 'http://store.steampowered.com/search/?developer=Artificial%20Mind' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Artificial Mind');
INSERT INTO store_developers (name, website_url) SELECT 'Artplant', 'http://store.steampowered.com/search/?developer=Artplant' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Artplant');
INSERT INTO store_developers (name, website_url) SELECT 'Artwaregames Inc.', 'http://store.steampowered.com/search/?developer=Artwaregames%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Artwaregames Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Ascaron', 'http://store.steampowered.com/search/?developer=Ascaron' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ascaron');
INSERT INTO store_developers (name, website_url) SELECT 'Ascaron Entertainment ltd.', 'http://store.steampowered.com/search/?developer=Ascaron%20Entertainment%20ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ascaron Entertainment ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Ascaron Software', 'http://store.steampowered.com/search/?developer=Ascaron%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ascaron Software');
INSERT INTO store_developers (name, website_url) SELECT 'ASK Homework', 'http://store.steampowered.com/search/?developer=ASK%20Homework' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ASK Homework');
INSERT INTO store_developers (name, website_url) SELECT 'Asobo Studio SARL', 'http://store.steampowered.com/search/?developer=Asobo%20Studio%20SARL' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Asobo Studio SARL');
INSERT INTO store_developers (name, website_url) SELECT 'Aspyr (Mac)', 'https://store.steampowered.com/developer/Aspyr' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aspyr (Mac)');
INSERT INTO store_developers (name, website_url) SELECT 'Aspyr Media, Inc.', 'http://store.steampowered.com/search/?developer=Aspyr%20Media%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aspyr Media, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Aspyr Studios', 'http://store.steampowered.com/search/?developer=Aspyr%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aspyr Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Astragon/TML Studios', 'http://store.steampowered.com/search/?developer=Astragon%2FTML%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Astragon/TML Studios');
INSERT INTO store_developers (name, website_url) SELECT 'ASTRO PORT', 'http://store.steampowered.com/search/?developer=ASTRO%20PORT' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ASTRO PORT');
INSERT INTO store_developers (name, website_url) SELECT 'Asylum', 'http://store.steampowered.com/search/?developer=Asylum' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Asylum');
INSERT INTO store_developers (name, website_url) SELECT 'Atari', 'http://store.steampowered.com/search/?developer=Atari' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Atari');
INSERT INTO store_developers (name, website_url) SELECT 'Aterdux Entertainment', 'http://store.steampowered.com/search/?developer=Aterdux%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aterdux Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Atomic Games', 'http://store.steampowered.com/search/?developer=Atomic%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Atomic Games');
INSERT INTO store_developers (name, website_url) SELECT 'Atomic Motion', 'http://store.steampowered.com/search/?developer=Atomic%20Motion' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Atomic Motion');
INSERT INTO store_developers (name, website_url) SELECT 'Atomix Productions', 'http://store.steampowered.com/search/?developer=Atomix%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Atomix Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Auran Holdings Pty. Ltd.', 'http://store.steampowered.com/search/?developer=Auran%20Holdings%20Pty.%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Auran Holdings Pty. Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Auroch Digital', 'http://store.steampowered.com/search/?developer=Auroch%20Digital' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Auroch Digital');
INSERT INTO store_developers (name, website_url) SELECT 'Avalanche', 'http://store.steampowered.com/search/?developer=Avalanche' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Avalanche');
INSERT INTO store_developers (name, website_url) SELECT 'Avalanche Studios', 'http://store.steampowered.com/search/?developer=Avalanche%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Avalanche Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Avalon Style Entertainment', 'http://store.steampowered.com/search/?developer=Avalon%20Style%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Avalon Style Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Aventurine SA', 'http://store.steampowered.com/search/?developer=Aventurine%20SA' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Aventurine SA');
INSERT INTO store_developers (name, website_url) SELECT 'AWAR', 'http://store.steampowered.com/search/?developer=AWAR' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='AWAR');
INSERT INTO store_developers (name, website_url) SELECT 'AWE Games', 'http://store.steampowered.com/search/?developer=AWE%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='AWE Games');
INSERT INTO store_developers (name, website_url) SELECT 'Awem Studio', 'http://store.steampowered.com/search/?developer=Awem%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Awem Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Awesome Games Studio', 'http://store.steampowered.com/search/?developer=Awesome%20Games%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Awesome Games Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Axis Game Factory', 'http://store.steampowered.com/search/?developer=Axis%20Game%20Factory' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Axis Game Factory');
INSERT INTO store_developers (name, website_url) SELECT 'b-Alive', 'http://store.steampowered.com/search/?developer=b-Alive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='b-Alive');
INSERT INTO store_developers (name, website_url) SELECT 'Babylon', 'http://store.steampowered.com/search/?developer=Babylon' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Babylon');
INSERT INTO store_developers (name, website_url) SELECT 'Bacon Wrapped Games', 'http://store.steampowered.com/search/?developer=Bacon%20Wrapped%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bacon Wrapped Games');
INSERT INTO store_developers (name, website_url) SELECT 'Badland Studio', 'http://store.steampowered.com/search/?developer=Badland%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Badland Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Bamtang', 'http://store.steampowered.com/search/?developer=Bamtang' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bamtang');
INSERT INTO store_developers (name, website_url) SELECT 'Basilisk Games', 'http://store.steampowered.com/search/?developer=Basilisk%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Basilisk Games');
INSERT INTO store_developers (name, website_url) SELECT 'Battery Studio', 'http://store.steampowered.com/search/?developer=Battery%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Battery Studio');
INSERT INTO store_developers (name, website_url) SELECT 'BattleGoat Studios', 'http://store.steampowered.com/search/?developer=BattleGoat%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BattleGoat Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Beamdog', 'http://store.steampowered.com/search/?developer=Beamdog' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Beamdog');
INSERT INTO store_developers (name, website_url) SELECT 'Beatnik Games', 'http://store.steampowered.com/search/?developer=Beatnik%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Beatnik Games');
INSERT INTO store_developers (name, website_url) SELECT 'Beautiful Game Studios', 'http://store.steampowered.com/search/?developer=Beautiful%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Beautiful Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Beautifun Games', 'http://store.steampowered.com/search/?developer=Beautifun%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Beautifun Games');
INSERT INTO store_developers (name, website_url) SELECT 'Bedlam Games', 'http://store.steampowered.com/search/?developer=Bedlam%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bedlam Games');
INSERT INTO store_developers (name, website_url) SELECT 'Beenox', 'http://store.steampowered.com/search/?developer=Beenox' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Beenox');
INSERT INTO store_developers (name, website_url) SELECT 'Behaviour', 'http://store.steampowered.com/search/?developer=Behaviour' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Behaviour');
INSERT INTO store_developers (name, website_url) SELECT 'Behaviour Interactive', 'http://store.steampowered.com/search/?developer=Behaviour%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Behaviour Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Behold Studios', 'http://store.steampowered.com/search/?developer=Behold%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Behold Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Ben Garney', 'http://store.steampowered.com/search/?developer=Ben%20Garney' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ben Garney');
INSERT INTO store_developers (name, website_url) SELECT 'Ben Prunty Music', 'http://store.steampowered.com/search/?developer=Ben%20Prunty%20Music' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ben Prunty Music');
INSERT INTO store_developers (name, website_url) SELECT 'Benjamin Rivers', 'http://store.steampowered.com/search/?developer=Benjamin%20Rivers' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Benjamin Rivers');
INSERT INTO store_developers (name, website_url) SELECT 'Best Way', 'http://store.steampowered.com/search/?developer=Best%20Way' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Best Way');
INSERT INTO store_developers (name, website_url) SELECT 'BetaDwarf', 'http://store.steampowered.com/search/?developer=BetaDwarf' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BetaDwarf');
INSERT INTO store_developers (name, website_url) SELECT 'Bethesda Game Studios', 'http://store.steampowered.com/search/?developer=Bethesda%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bethesda Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'BG2 Team', 'http://store.steampowered.com/search/?developer=BG2%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BG2 Team');
INSERT INTO store_developers (name, website_url) SELECT 'Biart', 'http://store.steampowered.com/search/?developer=Biart' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Biart');
INSERT INTO store_developers (name, website_url) SELECT 'Big Ben Interactive', 'http://store.steampowered.com/search/?developer=Big%20Ben%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Big Ben Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Big Fat Alien', 'http://store.steampowered.com/search/?developer=Big%20Fat%20Alien' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Big Fat Alien');
INSERT INTO store_developers (name, website_url) SELECT 'Big Fish Games', 'http://store.steampowered.com/search/?developer=Big%20Fish%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Big Fish Games');
INSERT INTO store_developers (name, website_url) SELECT 'Big Huge Games', 'http://store.steampowered.com/search/?developer=Big%20Huge%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Big Huge Games');
INSERT INTO store_developers (name, website_url) SELECT 'Big Robot Ltd', 'http://store.steampowered.com/search/?developer=Big%20Robot%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Big Robot Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Big Sandwich Games', 'http://store.steampowered.com/search/?developer=Big%20Sandwich%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Big Sandwich Games');
INSERT INTO store_developers (name, website_url) SELECT 'Big Splash Games, LLC', 'http://store.steampowered.com/search/?developer=Big%20Splash%20Games%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Big Splash Games, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'BigAnt Studios', 'http://store.steampowered.com/search/?developer=BigAnt%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BigAnt Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Binary Fortress Software', 'http://store.steampowered.com/search/?developer=Binary%20Fortress%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Binary Fortress Software');
INSERT INTO store_developers (name, website_url) SELECT 'Binary Takeover', 'http://store.steampowered.com/search/?developer=Binary%20Takeover' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Binary Takeover');
INSERT INTO store_developers (name, website_url) SELECT 'BioWare', 'http://store.steampowered.com/search/?developer=BioWare' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BioWare');
INSERT INTO store_developers (name, website_url) SELECT 'BioWare Corporation', 'http://store.steampowered.com/search/?developer=BioWare%20Corporation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BioWare Corporation');
INSERT INTO store_developers (name, website_url) SELECT 'Bit Blot, LLC', 'http://store.steampowered.com/search/?developer=Bit%20Blot%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bit Blot, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'bitComposer Games', 'http://store.steampowered.com/search/?developer=bitComposer%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='bitComposer Games');
INSERT INTO store_developers (name, website_url) SELECT 'BitSits Games', 'http://store.steampowered.com/search/?developer=BitSits%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BitSits Games');
INSERT INTO store_developers (name, website_url) SELECT 'Bizarre Creations', 'http://store.steampowered.com/search/?developer=Bizarre%20Creations' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bizarre Creations');
INSERT INTO store_developers (name, website_url) SELECT 'BL-Logic', 'http://store.steampowered.com/search/?developer=BL-Logic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BL-Logic');
INSERT INTO store_developers (name, website_url) SELECT 'Black Cat Games', 'http://store.steampowered.com/search/?developer=Black%20Cat%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Cat Games');
INSERT INTO store_developers (name, website_url) SELECT 'Black Element', 'http://store.steampowered.com/search/?developer=Black%20Element' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Element');
INSERT INTO store_developers (name, website_url) SELECT 'Black Forest Games', 'http://store.steampowered.com/search/?developer=Black%20Forest%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Forest Games');
INSERT INTO store_developers (name, website_url) SELECT 'Black Isle Studios', 'http://store.steampowered.com/search/?developer=Black%20Isle%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Isle Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Black Jacket Studios', 'http://store.steampowered.com/search/?developer=Black%20Jacket%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Jacket Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Black Lion Studios', 'http://store.steampowered.com/search/?developer=Black%20Lion%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Lion Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Black Market Games', 'http://store.steampowered.com/search/?developer=Black%20Market%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Market Games');
INSERT INTO store_developers (name, website_url) SELECT 'Black Pants Game Studio', 'http://store.steampowered.com/search/?developer=Black%20Pants%20Game%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Pants Game Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Black Sea Studios Ltd', 'http://store.steampowered.com/search/?developer=Black%20Sea%20Studios%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Black Sea Studios Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Blackcow Studios', 'http://store.steampowered.com/search/?developer=Blackcow%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blackcow Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Blackhole', 'http://store.steampowered.com/search/?developer=Blackhole' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blackhole');
INSERT INTO store_developers (name, website_url) SELECT 'Blacklight Studios', 'http://store.steampowered.com/search/?developer=Blacklight%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blacklight Studios');
INSERT INTO store_developers (name, website_url) SELECT 'BlackMark Studio', 'http://store.steampowered.com/search/?developer=BlackMark%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BlackMark Studio');
INSERT INTO store_developers (name, website_url) SELECT 'BlackMill Games', 'http://store.steampowered.com/search/?developer=BlackMill%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BlackMill Games');
INSERT INTO store_developers (name, website_url) SELECT 'Blackpipe', 'http://store.steampowered.com/search/?developer=Blackpipe' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blackpipe');
INSERT INTO store_developers (name, website_url) SELECT 'Blackpowder Games', 'http://store.steampowered.com/search/?developer=Blackpowder%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blackpowder Games');
INSERT INTO store_developers (name, website_url) SELECT 'Bleank', 'http://store.steampowered.com/search/?developer=Bleank' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bleank');
INSERT INTO store_developers (name, website_url) SELECT 'Blendo Games', 'http://store.steampowered.com/search/?developer=Blendo%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blendo Games');
INSERT INTO store_developers (name, website_url) SELECT 'Blind Mind Studios', 'http://store.steampowered.com/search/?developer=Blind%20Mind%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blind Mind Studios');
INSERT INTO store_developers (name, website_url) SELECT 'BlinkWorks Media', 'http://store.steampowered.com/search/?developer=BlinkWorks%20Media' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BlinkWorks Media');
INSERT INTO store_developers (name, website_url) SELECT 'Blit Software', 'http://store.steampowered.com/search/?developer=Blit%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blit Software');
INSERT INTO store_developers (name, website_url) SELECT 'Blitz Games Studio, Ltd.', 'http://store.steampowered.com/search/?developer=Blitz%20Games%20Studio%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blitz Games Studio, Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Blue Bottle Games', 'http://store.steampowered.com/search/?developer=Blue%20Bottle%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blue Bottle Games');
INSERT INTO store_developers (name, website_url) SELECT 'Blue Byte', 'http://store.steampowered.com/search/?developer=Blue%20Byte' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blue Byte');
INSERT INTO store_developers (name, website_url) SELECT 'Blue Castle Games', 'http://store.steampowered.com/search/?developer=Blue%20Castle%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blue Castle Games');
INSERT INTO store_developers (name, website_url) SELECT 'Blue Fang', 'http://store.steampowered.com/search/?developer=Blue%20Fang' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blue Fang');
INSERT INTO store_developers (name, website_url) SELECT 'Blue Isle Studios', 'http://store.steampowered.com/search/?developer=Blue%20Isle%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blue Isle Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Blue Omega Entertainment', 'http://store.steampowered.com/search/?developer=Blue%20Omega%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blue Omega Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'BlueByte', 'http://store.steampowered.com/search/?developer=BlueByte' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BlueByte');
INSERT INTO store_developers (name, website_url) SELECT 'BlueGiant Interactive', 'http://store.steampowered.com/search/?developer=BlueGiant%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BlueGiant Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Bluehole, Inc.', 'http://store.steampowered.com/search/?developer=Bluehole%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bluehole, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Blueline Games', 'http://store.steampowered.com/search/?developer=Blueline%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Blueline Games');
INSERT INTO store_developers (name, website_url) SELECT 'Bluestrike', 'http://store.steampowered.com/search/?developer=Bluestrike' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bluestrike');
INSERT INTO store_developers (name, website_url) SELECT 'blurredVision', 'http://store.steampowered.com/search/?developer=blurredVision' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='blurredVision');
INSERT INTO store_developers (name, website_url) SELECT 'Bohemia Interactive', 'http://store.steampowered.com/search/?developer=Bohemia%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bohemia Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Bootsnake Games', 'http://store.steampowered.com/search/?developer=Bootsnake%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bootsnake Games');
INSERT INTO store_developers (name, website_url) SELECT 'Born Ready Games Ltd.', 'http://store.steampowered.com/search/?developer=Born%20Ready%20Games%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Born Ready Games Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Boss Baddie', 'http://store.steampowered.com/search/?developer=Boss%20Baddie' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Boss Baddie');
INSERT INTO store_developers (name, website_url) SELECT 'Bossa Studios', 'http://store.steampowered.com/search/?developer=Bossa%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bossa Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Brady Games', 'http://store.steampowered.com/search/?developer=Brady%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Brady Games');
INSERT INTO store_developers (name, website_url) SELECT 'Brain Candy', 'http://store.steampowered.com/search/?developer=Brain%20Candy' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Brain Candy');
INSERT INTO store_developers (name, website_url) SELECT 'Brain Slap Studio', 'http://store.steampowered.com/search/?developer=Brain%20Slap%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Brain Slap Studio');
INSERT INTO store_developers (name, website_url) SELECT 'BrainBread Team', 'http://store.steampowered.com/search/?developer=BrainBread%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BrainBread Team');
INSERT INTO store_developers (name, website_url) SELECT 'BrainDistrict', 'http://store.steampowered.com/search/?developer=BrainDistrict' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BrainDistrict');
INSERT INTO store_developers (name, website_url) SELECT 'Brandon Brizzi', 'http://store.steampowered.com/search/?developer=Brandon%20Brizzi' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Brandon Brizzi');
INSERT INTO store_developers (name, website_url) SELECT 'Brawsome', 'http://store.steampowered.com/search/?developer=Brawsome' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Brawsome');
INSERT INTO store_developers (name, website_url) SELECT 'BreakAway Games', 'http://store.steampowered.com/search/?developer=BreakAway%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BreakAway Games');
INSERT INTO store_developers (name, website_url) SELECT 'Brian Cronin', 'http://store.steampowered.com/search/?developer=Brian%20Cronin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Brian Cronin');
INSERT INTO store_developers (name, website_url) SELECT 'Bright Future', 'http://store.steampowered.com/search/?developer=Bright%20Future' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bright Future');
INSERT INTO store_developers (name, website_url) SELECT 'Bright Future GmbH', 'http://store.steampowered.com/search/?developer=Bright%20Future%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bright Future GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'Brightside Games', 'http://store.steampowered.com/search/?developer=Brightside%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Brightside Games');
INSERT INTO store_developers (name, website_url) SELECT 'Broken Rules', 'http://store.steampowered.com/search/?developer=Broken%20Rules' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Broken Rules');
INSERT INTO store_developers (name, website_url) SELECT 'BUGBEAR', 'http://store.steampowered.com/search/?developer=BUGBEAR' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BUGBEAR');
INSERT INTO store_developers (name, website_url) SELECT 'Bugbear Entertainment', 'http://store.steampowered.com/search/?developer=Bugbear%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Bugbear Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Buka', 'http://store.steampowered.com/search/?developer=Buka' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Buka');
INSERT INTO store_developers (name, website_url) SELECT 'Burut CT', 'http://store.steampowered.com/search/?developer=Burut%20CT' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Burut CT');
INSERT INTO store_developers (name, website_url) SELECT 'BWF/Dreamlore/N-Game', 'http://store.steampowered.com/search/?developer=BWF%2FDreamlore%2FN-Game' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='BWF/Dreamlore/N-Game');
INSERT INTO store_developers (name, website_url) SELECT 'Cadenza Interactive', 'http://store.steampowered.com/search/?developer=Cadenza%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cadenza Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Cakewalk', 'http://store.steampowered.com/search/?developer=Cakewalk' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cakewalk');
INSERT INTO store_developers (name, website_url) SELECT 'Camel101 LLC', 'http://store.steampowered.com/search/?developer=Camel101%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Camel101 LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Candygun Games', 'http://store.steampowered.com/search/?developer=Candygun%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Candygun Games');
INSERT INTO store_developers (name, website_url) SELECT 'Capcom', 'http://store.steampowered.com/search/?developer=Capcom' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Capcom');
INSERT INTO store_developers (name, website_url) SELECT 'CAPCOM Co., Ltd.', 'http://store.steampowered.com/search/?developer=CAPCOM%20Co.%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CAPCOM Co., Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Capcom U.S.A., Inc.', 'http://store.steampowered.com/search/?developer=Capcom%20U.S.A.%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Capcom U.S.A., Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Capcom Vancouver', 'http://store.steampowered.com/search/?developer=Capcom%20Vancouver' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Capcom Vancouver');
INSERT INTO store_developers (name, website_url) SELECT 'Capybara', 'http://store.steampowered.com/search/?developer=Capybara' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Capybara');
INSERT INTO store_developers (name, website_url) SELECT 'Capybara Games', 'http://store.steampowered.com/search/?developer=Capybara%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Capybara Games');
INSERT INTO store_developers (name, website_url) SELECT 'Carbon Games', 'http://store.steampowered.com/search/?developer=Carbon%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Carbon Games');
INSERT INTO store_developers (name, website_url) SELECT 'Cardboard Computer', 'http://store.steampowered.com/search/?developer=Cardboard%20Computer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cardboard Computer');
INSERT INTO store_developers (name, website_url) SELECT 'Carlsen Games', 'http://store.steampowered.com/search/?developer=Carlsen%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Carlsen Games');
INSERT INTO store_developers (name, website_url) SELECT 'Cateia Games', 'http://store.steampowered.com/search/?developer=Cateia%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cateia Games');
INSERT INTO store_developers (name, website_url) SELECT 'Cauldron', 'http://store.steampowered.com/search/?developer=Cauldron' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cauldron');
INSERT INTO store_developers (name, website_url) SELECT 'CCP', 'http://store.steampowered.com/search/?developer=CCP' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CCP');
INSERT INTO store_developers (name, website_url) SELECT 'CD Projekt RED', 'http://store.steampowered.com/search/?developer=CD%20Projekt%20RED' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CD Projekt RED');
INSERT INTO store_developers (name, website_url) SELECT 'Cellar Door Games', 'http://store.steampowered.com/search/?developer=Cellar%20Door%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cellar Door Games');
INSERT INTO store_developers (name, website_url) SELECT 'Centauri Production', 'http://store.steampowered.com/search/?developer=Centauri%20Production' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Centauri Production');
INSERT INTO store_developers (name, website_url) SELECT 'Certain Affinity™', 'http://store.steampowered.com/search/?developer=Certain%20Affinity%E2%84%A2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Certain Affinity™');
INSERT INTO store_developers (name, website_url) SELECT 'Chad Alan Cuddigan', 'http://store.steampowered.com/search/?developer=Chad%20Alan%20Cuddigan' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Chad Alan Cuddigan');
INSERT INTO store_developers (name, website_url) SELECT 'Chainsawesome Games', 'http://store.steampowered.com/search/?developer=Chainsawesome%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Chainsawesome Games');
INSERT INTO store_developers (name, website_url) SELECT 'ChangYou.com (US), Inc. (GameFuse.com)', 'http://store.steampowered.com/search/?developer=ChangYou.com%20%28US%29%2C%20Inc.%20%28GameFuse.com%29' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ChangYou.com (US), Inc. (GameFuse.com)');
INSERT INTO store_developers (name, website_url) SELECT 'Chaos Concept', 'http://store.steampowered.com/search/?developer=Chaos%20Concept' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Chaos Concept');
INSERT INTO store_developers (name, website_url) SELECT 'Chasing Carrots', 'http://store.steampowered.com/search/?developer=Chasing%20Carrots' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Chasing Carrots');
INSERT INTO store_developers (name, website_url) SELECT 'Cherry Pop Games', 'http://store.steampowered.com/search/?developer=Cherry%20Pop%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cherry Pop Games');
INSERT INTO store_developers (name, website_url) SELECT 'Christine Love', 'http://store.steampowered.com/search/?developer=Christine%20Love' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Christine Love');
INSERT INTO store_developers (name, website_url) SELECT 'Chronic Logic', 'http://store.steampowered.com/search/?developer=Chronic%20Logic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Chronic Logic');
INSERT INTO store_developers (name, website_url) SELECT 'CI Games', 'http://store.steampowered.com/search/?developer=CI%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CI Games');
INSERT INTO store_developers (name, website_url) SELECT 'Cinemax', 'http://www.cinemax.cz/default.asp?eng' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cinemax');
INSERT INTO store_developers (name, website_url) SELECT 'CINEMAX, s.r.o.', 'http://store.steampowered.com/search/?developer=CINEMAX%2C%20s.r.o.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CINEMAX, s.r.o.');
INSERT INTO store_developers (name, website_url) SELECT 'Cipher Prime Studios', 'http://store.steampowered.com/search/?developer=Cipher%20Prime%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cipher Prime Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Citeremis Inc.', 'http://store.steampowered.com/search/?developer=Citeremis%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Citeremis Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'City Interactive', 'http://store.steampowered.com/search/?developer=City%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='City Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'City Interactive S.A.', 'http://store.steampowered.com/search/?developer=City%20Interactive%20S.A.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='City Interactive S.A.');
INSERT INTO store_developers (name, website_url) SELECT 'CJ Game Lab', 'http://store.steampowered.com/search/?developer=CJ%20Game%20Lab' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CJ Game Lab');
INSERT INTO store_developers (name, website_url) SELECT 'CJ GameLab', 'http://store.steampowered.com/search/?developer=CJ%20GameLab' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CJ GameLab');
INSERT INTO store_developers (name, website_url) SELECT 'CJ GamesLab', 'http://store.steampowered.com/search/?developer=CJ%20GamesLab' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CJ GamesLab');
INSERT INTO store_developers (name, website_url) SELECT 'CJ Internet Game Studio', 'http://store.steampowered.com/search/?developer=CJ%20Internet%20Game%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CJ Internet Game Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Clear Crown Studios', 'http://store.steampowered.com/search/?developer=Clear%20Crown%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Clear Crown Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Cliffhanger Productions', 'http://store.steampowered.com/search/?developer=Cliffhanger%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cliffhanger Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Climax Studios', 'http://store.steampowered.com/search/?developer=Climax%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Climax Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Clockstone', 'http://store.steampowered.com/search/?developer=Clockstone' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Clockstone');
INSERT INTO store_developers (name, website_url) SELECT 'ClockStone Studios', 'http://store.steampowered.com/search/?developer=ClockStone%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ClockStone Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Cloud 9 Studio', 'http://store.steampowered.com/search/?developer=Cloud%209%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cloud 9 Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Cobra Mobile', 'http://store.steampowered.com/search/?developer=Cobra%20Mobile' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cobra Mobile');
INSERT INTO store_developers (name, website_url) SELECT 'Cobra Mobile Limited', 'http://store.steampowered.com/search/?developer=Cobra%20Mobile%20Limited' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cobra Mobile Limited');
INSERT INTO store_developers (name, website_url) SELECT 'Cockroach Ink.', 'http://store.steampowered.com/search/?developer=Cockroach%20Ink.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cockroach Ink.');
INSERT INTO store_developers (name, website_url) SELECT 'Code Avarice', 'http://store.steampowered.com/search/?developer=Code%20Avarice' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Code Avarice');
INSERT INTO store_developers (name, website_url) SELECT 'CodeBrush Games', 'http://store.steampowered.com/search/?developer=CodeBrush%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CodeBrush Games');
INSERT INTO store_developers (name, website_url) SELECT 'CodeHatch', 'http://store.steampowered.com/search/?developer=CodeHatch' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CodeHatch');
INSERT INTO store_developers (name, website_url) SELECT 'Codemasters', 'http://store.steampowered.com/search/?developer=Codemasters' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Codemasters');
INSERT INTO store_developers (name, website_url) SELECT 'Codemasters - Birmingham Studio', 'http://store.steampowered.com/search/?developer=Codemasters%20-%20Birmingham%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Codemasters - Birmingham Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Codemasters Action Studio', 'http://store.steampowered.com/search/?developer=Codemasters%20Action%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Codemasters Action Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Codemasters Birmingham', 'http://store.steampowered.com/search/?developer=Codemasters%20Birmingham' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Codemasters Birmingham');
INSERT INTO store_developers (name, website_url) SELECT 'Codemasters Racing', 'http://store.steampowered.com/search/?developer=Codemasters%20Racing' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Codemasters Racing');
INSERT INTO store_developers (name, website_url) SELECT 'Codemasters Racing Studio', 'http://store.steampowered.com/search/?developer=Codemasters%20Racing%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Codemasters Racing Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Codemasters Studios', 'http://store.steampowered.com/search/?developer=Codemasters%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Codemasters Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Coffee Stain Studios', 'http://store.steampowered.com/search/?developer=Coffee%20Stain%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Coffee Stain Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Cold Beam Games', 'http://store.steampowered.com/search/?developer=Cold%20Beam%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cold Beam Games');
INSERT INTO store_developers (name, website_url) SELECT 'Colibri Games', 'http://store.steampowered.com/search/?developer=Colibri%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Colibri Games');
INSERT INTO store_developers (name, website_url) SELECT 'Colin Northway with art by Thomas Shahan', 'http://store.steampowered.com/search/?developer=Colin%20Northway%20with%20art%20by%20Thomas%20Shahan' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Colin Northway with art by Thomas Shahan');
INSERT INTO store_developers (name, website_url) SELECT 'Colossai Studio', 'http://store.steampowered.com/search/?developer=Colossai%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Colossai Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Colossal Order Ltd.', 'http://store.steampowered.com/search/?developer=Colossal%20Order%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Colossal Order Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Compulsion Games', 'http://store.steampowered.com/search/?developer=Compulsion%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Compulsion Games');
INSERT INTO store_developers (name, website_url) SELECT 'Copenhagen Game Collective', 'http://store.steampowered.com/search/?developer=Copenhagen%20Game%20Collective' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Copenhagen Game Collective');
INSERT INTO store_developers (name, website_url) SELECT 'Core Design', 'http://store.steampowered.com/search/?developer=Core%20Design' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Core Design');
INSERT INTO store_developers (name, website_url) SELECT 'Coreplay', 'http://store.steampowered.com/search/?developer=Coreplay' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Coreplay');
INSERT INTO store_developers (name, website_url) SELECT 'Coreplay GmbH', 'http://store.steampowered.com/search/?developer=Coreplay%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Coreplay GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'Cornfox & Brothers Ltd.', 'http://store.steampowered.com/search/?developer=%20Cornfox%20%26%20Brothers%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cornfox & Brothers Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Crackpot Entertainment', 'http://store.steampowered.com/search/?developer=Crackpot%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crackpot Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Crafty Studios', 'http://store.steampowered.com/search/?developer=Crafty%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crafty Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Crankshaft Games', 'http://store.steampowered.com/search/?developer=Crankshaft%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crankshaft Games');
INSERT INTO store_developers (name, website_url) SELECT 'Crazy Viking Studios', 'http://store.steampowered.com/search/?developer=Crazy%20Viking%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crazy Viking Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Creat Studios Inc', 'http://store.steampowered.com/search/?developer=Creat%20Studios%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Creat Studios Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Creative Assembly', 'http://store.steampowered.com/search/?developer=Creative%20Assembly' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Creative Assembly');
INSERT INTO store_developers (name, website_url) SELECT 'Creative Assembly, PC Port - Hardlight', 'http://store.steampowered.com/search/?developer=Creative%20Assembly%2C%20PC%20Port%20-%20Hardlight' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Creative Assembly, PC Port - Hardlight');
INSERT INTO store_developers (name, website_url) SELECT 'Crescent Moon Games', 'http://store.steampowered.com/search/?developer=Crescent%20Moon%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crescent Moon Games');
INSERT INTO store_developers (name, website_url) SELECT 'Criterion Games', 'http://store.steampowered.com/search/?developer=Criterion%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Criterion Games');
INSERT INTO store_developers (name, website_url) SELECT 'Critical Studio', 'http://store.steampowered.com/search/?developer=Critical%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Critical Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Crocodile Entertainment', 'http://store.steampowered.com/search/?developer=Crocodile%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crocodile Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Croteam', 'http://store.steampowered.com/search/?developer=Croteam' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Croteam');
INSERT INTO store_developers (name, website_url) SELECT 'Crunching Koalas', 'http://store.steampowered.com/search/?developer=Crunching%20Koalas' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crunching Koalas');
INSERT INTO store_developers (name, website_url) SELECT 'Cryptic Sea', 'http://store.steampowered.com/search/?developer=Cryptic%20Sea' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cryptic Sea');
INSERT INTO store_developers (name, website_url) SELECT 'Cryptic Studios', 'http://store.steampowered.com/search/?developer=Cryptic%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cryptic Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Crystal Dynamics', 'http://store.steampowered.com/search/?developer=Crystal%20Dynamics' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crystal Dynamics');
INSERT INTO store_developers (name, website_url) SELECT 'Crystal Dynamics Inc.', 'http://store.steampowered.com/search/?developer=Crystal%20Dynamics%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crystal Dynamics Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Crystal Empire Games', 'http://store.steampowered.com/search/?developer=Crystal%20Empire%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crystal Empire Games');
INSERT INTO store_developers (name, website_url) SELECT 'Crytek', 'http://store.steampowered.com/search/?developer=Crytek' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crytek');
INSERT INTO store_developers (name, website_url) SELECT 'Crytek Studios', 'http://store.steampowered.com/search/?developer=Crytek%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Crytek Studios');
INSERT INTO store_developers (name, website_url) SELECT 'CSR-Studios', 'http://store.steampowered.com/search/?developer=CSR-Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CSR-Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Cube Roots', 'http://store.steampowered.com/search/?developer=Cube%20Roots' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cube Roots');
INSERT INTO store_developers (name, website_url) SELECT 'Curve Studios', 'http://store.steampowered.com/search/?developer=Curve%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Curve Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Cyan Worlds', 'http://store.steampowered.com/search/?developer=Cyan%20Worlds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cyan Worlds');
INSERT INTO store_developers (name, website_url) SELECT 'Cyanide', 'http://store.steampowered.com/search/?developer=Cyanide' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cyanide');
INSERT INTO store_developers (name, website_url) SELECT 'Cyanide Montreal', 'http://store.steampowered.com/search/?developer=Cyanide%20Montreal%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cyanide Montreal');
INSERT INTO store_developers (name, website_url) SELECT 'Cyanide Studio', 'http://store.steampowered.com/search/?developer=Cyanide%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cyanide Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Cyanide Studio - Spiders Studios', 'http://store.steampowered.com/search/?developer=Cyanide%20Studio%20-%20Spiders%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cyanide Studio - Spiders Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Cyanide Studios', 'http://store.steampowered.com/search/?developer=Cyanide%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cyanide Studios');
INSERT INTO store_developers (name, website_url) SELECT 'CyberConnect 2', 'http://store.steampowered.com/search/?developer=CyberConnect%202' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CyberConnect 2');
INSERT INTO store_developers (name, website_url) SELECT 'Cyberlore', 'http://store.steampowered.com/search/?developer=Cyberlore' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Cyberlore');
INSERT INTO store_developers (name, website_url) SELECT 'CyberSports Ltd.', 'http://store.steampowered.com/search/?developer=CyberSports%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='CyberSports Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'D3', 'http://store.steampowered.com/search/?developer=D3' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='D3');
INSERT INTO store_developers (name, website_url) SELECT 'D3Publisher of America, Inc.', 'http://store.steampowered.com/search/?developer=D3Publisher%20of%20America%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='D3Publisher of America, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Daedalic Entertainment', 'http://store.steampowered.com/search/?developer=Daedalic%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Daedalic Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Dagger Games', 'http://store.steampowered.com/search/?developer=Dagger%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dagger Games');
INSERT INTO store_developers (name, website_url) SELECT 'Dancing Dots', 'http://store.steampowered.com/search/?developer=Dancing%20Dots' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dancing Dots');
INSERT INTO store_developers (name, website_url) SELECT 'Dark Artz Entertainment', 'http://store.steampowered.com/search/?developer=Dark%20Artz%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dark Artz Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Dark Castle Software', 'http://store.steampowered.com/search/?developer=Dark%20Castle%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dark Castle Software');
INSERT INTO store_developers (name, website_url) SELECT 'Dark Energy Digital Ltd.', 'http://store.steampowered.com/search/?developer=Dark%20Energy%20Digital%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dark Energy Digital Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Dark Vale Games', 'http://store.steampowered.com/search/?developer=Dark%20Vale%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dark Vale Games');
INSERT INTO store_developers (name, website_url) SELECT 'Dark Water Studios, Ltd.', 'http://store.steampowered.com/search/?developer=Dark%20Water%20Studios%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dark Water Studios, Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Darkest Hour Team', 'http://store.steampowered.com/search/?developer=Darkest%20Hour%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Darkest Hour Team');
INSERT INTO store_developers (name, website_url) SELECT 'DarkGod', 'http://store.steampowered.com/search/?developer=DarkGod' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DarkGod');
INSERT INTO store_developers (name, website_url) SELECT 'Darkling Room', 'http://store.steampowered.com/search/?developer=Darkling%20Room' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Darkling Room');
INSERT INTO store_developers (name, website_url) SELECT 'Darkworks', 'http://store.steampowered.com/search/?developer=Darkworks' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Darkworks');
INSERT INTO store_developers (name, website_url) SELECT 'Data Realms, LLC', 'http://store.steampowered.com/search/?developer=Data%20Realms%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Data Realms, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'David Williamson', 'http://store.steampowered.com/search/?developer=David%20Williamson' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='David Williamson');
INSERT INTO store_developers (name, website_url) SELECT 'Day 1 Studios', 'http://store.steampowered.com/search/?developer=Day%201%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Day 1 Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Days of Wonder', 'http://store.steampowered.com/search/?developer=Days%20of%20Wonder' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Days of Wonder');
INSERT INTO store_developers (name, website_url) SELECT 'Dead Mage', 'http://store.steampowered.com/search/?developer=Dead%20Mage' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dead Mage');
INSERT INTO store_developers (name, website_url) SELECT 'Dead Shark Triplepunch', 'http://store.steampowered.com/search/?developer=Dead%20Shark%20Triplepunch' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dead Shark Triplepunch');
INSERT INTO store_developers (name, website_url) SELECT 'Deadline Games', 'http://store.steampowered.com/search/?developer=Deadline%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Deadline Games');
INSERT INTO store_developers (name, website_url) SELECT 'Deck 13', 'http://store.steampowered.com/search/?developer=Deck%2013' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Deck 13');
INSERT INTO store_developers (name, website_url) SELECT 'Deck 13 Interactive', 'http://store.steampowered.com/search/?developer=Deck%2013%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Deck 13 Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Dedication Games', 'http://store.steampowered.com/search/?developer=Dedication%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dedication Games');
INSERT INTO store_developers (name, website_url) SELECT 'Deep Red Limited', 'http://store.steampowered.com/search/?developer=Deep%20Red%20Limited' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Deep Red Limited');
INSERT INTO store_developers (name, website_url) SELECT 'Deep Silver Volition', 'http://store.steampowered.com/search/?developer=Deep%20Silver%20Volition' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Deep Silver Volition');
INSERT INTO store_developers (name, website_url) SELECT 'Deepred', 'http://store.steampowered.com/search/?developer=Deepred' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Deepred');
INSERT INTO store_developers (name, website_url) SELECT 'Defence Alliance Team', 'http://store.steampowered.com/search/?developer=Defence%20Alliance%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Defence Alliance Team');
INSERT INTO store_developers (name, website_url) SELECT 'Degica', 'http://store.steampowered.com/search/?developer=Degica' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Degica');
INSERT INTO store_developers (name, website_url) SELECT 'Dejobaan Games, LLC', 'http://store.steampowered.com/search/?developer=Dejobaan%20Games%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dejobaan Games, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Dekovir Entertainment', 'http://store.steampowered.com/search/?developer=Dekovir%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dekovir Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Demiurge Studios', 'http://store.steampowered.com/search/?developer=Demiurge%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Demiurge Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Dennaton Games', 'http://store.steampowered.com/search/?developer=Dennaton%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dennaton Games');
INSERT INTO store_developers (name, website_url) SELECT 'Destrax Games', 'http://store.steampowered.com/search/?developer=Destrax%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Destrax Games');
INSERT INTO store_developers (name, website_url) SELECT 'Devil''s Details', 'http://store.steampowered.com/search/?developer=Devil%27s%20Details' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Devil''s Details');
INSERT INTO store_developers (name, website_url) SELECT 'Dialogue Design', 'http://store.steampowered.com/search/?developer=Dialogue%20Design' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dialogue Design');
INSERT INTO store_developers (name, website_url) SELECT 'DICE', 'http://store.steampowered.com/search/?developer=DICE' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DICE');
INSERT INTO store_developers (name, website_url) SELECT 'DiezelPower', 'http://store.steampowered.com/search/?developer=DiezelPower' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DiezelPower');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Arrow', 'http://store.steampowered.com/search/?developer=Digital%20Arrow' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Arrow');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Eel', 'http://store.steampowered.com/search/?developer=Digital%20Eel' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Eel');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Extremes', 'http://store.steampowered.com/search/?developer=Digital%20Extremes' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Extremes');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Leisure Inc.', 'http://store.steampowered.com/search/?developer=Digital%20Leisure%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Leisure Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Paintball Team', 'http://store.steampowered.com/search/?developer=Digital%20Paintball%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Paintball Team');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Reality', 'http://store.steampowered.com/search/?developer=Digital%20Reality' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Reality');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Reality Software & Playbox', 'http://store.steampowered.com/search/?developer=Digital%20Reality%20Software%20%26%20Playbox' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Reality Software & Playbox');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Traction', 'http://store.steampowered.com/search/?developer=Digital%20Traction' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Traction');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Train Model', 'http://store.steampowered.com/search/?developer=Digital%20Train%20Model' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Train Model');
INSERT INTO store_developers (name, website_url) SELECT 'Digital Train Models', 'http://store.steampowered.com/search/?developer=Digital%20Train%20Models' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digital Train Models');
INSERT INTO store_developers (name, website_url) SELECT 'Digitalmindsoft', 'http://store.steampowered.com/search/?developer=Digitalmindsoft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Digitalmindsoft');
INSERT INTO store_developers (name, website_url) SELECT 'DigitalTrainModel', 'http://store.steampowered.com/search/?developer=DigitalTrainModel' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DigitalTrainModel');
INSERT INTO store_developers (name, website_url) SELECT 'Dmytry Lavrov', 'http://store.steampowered.com/search/?developer=Dmytry%20Lavrov' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dmytry Lavrov');
INSERT INTO store_developers (name, website_url) SELECT 'DnS Development', 'http://store.steampowered.com/search/?developer=DnS%20Development' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DnS Development');
INSERT INTO store_developers (name, website_url) SELECT 'Doctor Entertainment', 'http://store.steampowered.com/search/?developer=Doctor%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Doctor Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Doctor Entertainment AB', 'http://store.steampowered.com/search/?developer=Doctor%20Entertainment%20AB' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Doctor Entertainment AB');
INSERT INTO store_developers (name, website_url) SELECT 'DONTNOD Entertainment', 'http://store.steampowered.com/search/?developer=DONTNOD%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DONTNOD Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'DotEmu', 'http://store.steampowered.com/search/?developer=DotEmu' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DotEmu');
INSERT INTO store_developers (name, website_url) SELECT 'Double Fine', 'http://store.steampowered.com/search/?developer=Double%20Fine' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Double Fine');
INSERT INTO store_developers (name, website_url) SELECT 'Double Fine Productions', 'http://store.steampowered.com/search/?developer=Double%20Fine%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Double Fine Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Double Helix Games', 'http://store.steampowered.com/search/?developer=Double%20Helix%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Double Helix Games');
INSERT INTO store_developers (name, website_url) SELECT 'DoubleDutch Games', 'http://store.steampowered.com/search/?developer=DoubleDutch%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DoubleDutch Games');
INSERT INTO store_developers (name, website_url) SELECT 'doublesix', 'http://store.steampowered.com/search/?developer=doublesix' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='doublesix');
INSERT INTO store_developers (name, website_url) SELECT 'Doublesix Games', 'http://store.steampowered.com/search/?developer=Doublesix%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Doublesix Games');
INSERT INTO store_developers (name, website_url) SELECT 'DPad Studios', 'http://store.steampowered.com/search/?developer=DPad%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DPad Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Dragonfly', 'http://store.steampowered.com/search/?developer=Dragonfly' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dragonfly');
INSERT INTO store_developers (name, website_url) SELECT 'Dream Forge Entertainment, LLC', 'http://store.steampowered.com/search/?developer=Dream%20Forge%20Entertainment%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dream Forge Entertainment, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Dreamatrix', 'http://store.steampowered.com/search/?developer=Dreamatrix' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dreamatrix');
INSERT INTO store_developers (name, website_url) SELECT 'Dreampainters', 'http://store.steampowered.com/search/?developer=Dreampainters' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dreampainters');
INSERT INTO store_developers (name, website_url) SELECT 'DrinkBox Studios', 'http://store.steampowered.com/search/?developer=DrinkBox%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DrinkBox Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Droqen', 'http://store.steampowered.com/search/?developer=Droqen' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Droqen');
INSERT INTO store_developers (name, website_url) SELECT 'DTP', 'http://store.steampowered.com/search/?developer=DTP' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='DTP');
INSERT INTO store_developers (name, website_url) SELECT 'dtp – young entertainment Gmbh & Co. KG', 'http://store.steampowered.com/search/?developer=dtp%20%E2%80%93%20young%20entertainment%20Gmbh%20%26%20Co.%20KG' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='dtp – young entertainment Gmbh & Co. KG');
INSERT INTO store_developers (name, website_url) SELECT 'Dumb and Fat Games', 'http://store.steampowered.com/search/?developer=Dumb%20and%20Fat%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dumb and Fat Games');
INSERT INTO store_developers (name, website_url) SELECT 'Dust Devil Studios Inc.', 'http://store.steampowered.com/search/?developer=Dust%20Devil%20Studios%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dust Devil Studios Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Dylan Fitterer', 'http://store.steampowered.com/search/?developer=Dylan%20Fitterer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dylan Fitterer');
INSERT INTO store_developers (name, website_url) SELECT 'Dystopia Team', 'http://store.steampowered.com/search/?developer=Dystopia%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Dystopia Team');
INSERT INTO store_developers (name, website_url) SELECT 'EA - Maxis', 'http://store.steampowered.com/search/?developer=EA%20-%20Maxis' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EA - Maxis');
INSERT INTO store_developers (name, website_url) SELECT 'EA Black Box', 'http://store.steampowered.com/search/?developer=EA%20Black%20Box' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EA Black Box');
INSERT INTO store_developers (name, website_url) SELECT 'EA Los Angeles', 'http://store.steampowered.com/search/?developer=EA%20Los%20Angeles' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EA Los Angeles');
INSERT INTO store_developers (name, website_url) SELECT 'EA Phenomic', 'http://store.steampowered.com/search/?developer=EA%20Phenomic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EA Phenomic');
INSERT INTO store_developers (name, website_url) SELECT 'EA Redwood Shores', 'http://store.steampowered.com/search/?developer=EA%20Redwood%20Shores' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EA Redwood Shores');
INSERT INTO store_developers (name, website_url) SELECT 'Eagle Dynamics', 'http://store.steampowered.com/search/?developer=Eagle%20Dynamics' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eagle Dynamics');
INSERT INTO store_developers (name, website_url) SELECT 'Earth''s Special Forces Team', 'http://store.steampowered.com/search/?developer=Earth%27s%20Special%20Forces%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Earth''s Special Forces Team');
INSERT INTO store_developers (name, website_url) SELECT 'Easy Company', 'http://store.steampowered.com/search/?developer=Easy%20Company' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Easy Company');
INSERT INTO store_developers (name, website_url) SELECT 'EasyGameStation', 'http://store.steampowered.com/search/?developer=EasyGameStation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EasyGameStation');
INSERT INTO store_developers (name, website_url) SELECT 'Eclipse Games', 'http://store.steampowered.com/search/?developer=Eclipse%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eclipse Games');
INSERT INTO store_developers (name, website_url) SELECT 'Ed Key and David Kanaga', 'http://store.steampowered.com/search/?developer=Ed%20Key%20and%20David%20Kanaga' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ed Key and David Kanaga');
INSERT INTO store_developers (name, website_url) SELECT 'Edelweiss', 'http://store.steampowered.com/search/?developer=Edelweiss' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Edelweiss');
INSERT INTO store_developers (name, website_url) SELECT 'Eden Games', 'http://store.steampowered.com/search/?developer=Eden%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eden Games');
INSERT INTO store_developers (name, website_url) SELECT 'Eden Industries', 'http://store.steampowered.com/search/?developer=Eden%20Industries' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eden Industries');
INSERT INTO store_developers (name, website_url) SELECT 'Eden Studios', 'http://store.steampowered.com/search/?developer=Eden%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eden Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Edge of Reality', 'http://store.steampowered.com/search/?developer=Edge%20of%20Reality' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Edge of Reality');
INSERT INTO store_developers (name, website_url) SELECT 'Edmund McMillen and Florian Himsl', 'http://store.steampowered.com/search/?developer=Edmund%20McMillen%20and%20Florian%20Himsl' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Edmund McMillen and Florian Himsl');
INSERT INTO store_developers (name, website_url) SELECT 'Edmund McMillen, Florian Himsl', 'http://store.steampowered.com/search/?developer=Edmund%20McMillen%2C%20Florian%20Himsl' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Edmund McMillen, Florian Himsl');
INSERT INTO store_developers (name, website_url) SELECT 'Edmund McMillen, Tyler Glaiel', 'http://store.steampowered.com/search/?developer=Edmund%20McMillen%2C%20Tyler%20Glaiel' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Edmund McMillen, Tyler Glaiel');
INSERT INTO store_developers (name, website_url) SELECT 'Eggtooth Team', 'http://store.steampowered.com/search/?developer=Eggtooth%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eggtooth Team');
INSERT INTO store_developers (name, website_url) SELECT 'Egosoft', 'http://store.steampowered.com/search/?developer=Egosoft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Egosoft');
INSERT INTO store_developers (name, website_url) SELECT 'Eidos Interactive', 'http://store.steampowered.com/search/?developer=Eidos%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eidos Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Eidos Montreal', 'http://store.steampowered.com/search/?developer=Eidos%20Montreal' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eidos Montreal');
INSERT INTO store_developers (name, website_url) SELECT 'Eidos Studio Hungary', 'http://store.steampowered.com/search/?developer=Eidos%20Studio%20Hungary' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eidos Studio Hungary');
INSERT INTO store_developers (name, website_url) SELECT 'Eidos-Montréal', 'http://store.steampowered.com/search/?developer=Eidos-Montr%C3%A9al' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eidos-Montréal');
INSERT INTO store_developers (name, website_url) SELECT 'EightyEightGames', 'http://store.steampowered.com/search/?developer=EightyEightGames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EightyEightGames');
INSERT INTO store_developers (name, website_url) SELECT 'Eipix', 'http://store.steampowered.com/search/?developer=Eipix' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eipix');
INSERT INTO store_developers (name, website_url) SELECT 'Eko Software', 'http://store.steampowered.com/search/?developer=Eko%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eko Software');
INSERT INTO store_developers (name, website_url) SELECT 'Elecorn', 'http://store.steampowered.com/search/?developer=Elecorn' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Elecorn');
INSERT INTO store_developers (name, website_url) SELECT 'Electronic Arts', 'http://store.steampowered.com/search/?developer=Electronic%20Arts' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Electronic Arts');
INSERT INTO store_developers (name, website_url) SELECT 'Electronic Paradise', 'http://store.steampowered.com/search/?developer=Electronic%20Paradise' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Electronic Paradise');
INSERT INTO store_developers (name, website_url) SELECT 'Elemental Games', 'http://store.steampowered.com/search/?developer=Elemental%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Elemental Games');
INSERT INTO store_developers (name, website_url) SELECT 'Elephant Games', 'http://store.steampowered.com/search/?developer=Elephant%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Elephant Games');
INSERT INTO store_developers (name, website_url) SELECT 'Elite Games Team', 'http://store.steampowered.com/search/?developer=Elite%20Games%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Elite Games Team');
INSERT INTO store_developers (name, website_url) SELECT 'Elixir Studios', 'http://store.steampowered.com/search/?developer=Elixir%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Elixir Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Empires', 'http://store.steampowered.com/search/?developer=Empires' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Empires');
INSERT INTO store_developers (name, website_url) SELECT 'Empty Clip Studios', 'http://store.steampowered.com/search/?developer=Empty%20Clip%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Empty Clip Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Endless Loop Studios', 'http://store.steampowered.com/search/?developer=Endless%20Loop%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Endless Loop Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Endlessfluff Games', 'http://store.steampowered.com/search/?developer=Endlessfluff%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Endlessfluff Games');
INSERT INTO store_developers (name, website_url) SELECT 'Engient, Inc', 'http://store.steampowered.com/search/?developer=Engient%2C%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Engient, Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Enigma SP', 'http://store.steampowered.com/search/?developer=Enigma%20SP' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Enigma SP');
INSERT INTO store_developers (name, website_url) SELECT 'Enlight Software Limited', 'http://store.steampowered.com/search/?developer=Enlight%20Software%20Limited%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Enlight Software Limited');
INSERT INTO store_developers (name, website_url) SELECT 'Ensemble Studios', 'http://store.steampowered.com/search/?developer=Hidden%20Path%20Entertainment%2C%20Ensemble%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ensemble Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Enterbrain', 'http://store.steampowered.com/search/?developer=Enterbrain' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Enterbrain');
INSERT INTO store_developers (name, website_url) SELECT 'Entheogen Studios LLC', 'http://store.steampowered.com/search/?developer=Entheogen%20Studios%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Entheogen Studios LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Epic Games, Inc.', 'http://store.steampowered.com/search/?developer=Epic%20Games%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Epic Games, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Epiphany Games', 'http://store.steampowered.com/search/?developer=Epiphany%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Epiphany Games');
INSERT INTO store_developers (name, website_url) SELECT 'Eric Chahi', 'http://store.steampowered.com/search/?developer=Eric%20Chahi' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eric Chahi');
INSERT INTO store_developers (name, website_url) SELECT 'Eric Hartman', 'http://store.steampowered.com/search/?developer=Eric%20Hartman' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eric Hartman');
INSERT INTO store_developers (name, website_url) SELECT 'Erik Svedäng', 'http://store.steampowered.com/search/?developer=Erik%20Sved%C3%A4ng' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Erik Svedäng');
INSERT INTO store_developers (name, website_url) SELECT 'ES Team', 'http://store.steampowered.com/search/?developer=ES%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ES Team');
INSERT INTO store_developers (name, website_url) SELECT 'Eugen Systems', 'http://store.steampowered.com/search/?developer=Eugen%20Systems' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eugen Systems');
INSERT INTO store_developers (name, website_url) SELECT 'Eurocom', 'http://store.steampowered.com/search/?developer=Eurocom' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eurocom');
INSERT INTO store_developers (name, website_url) SELECT 'Eutechnyx', 'http://store.steampowered.com/search/?developer=Eutechnyx' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eutechnyx');
INSERT INTO store_developers (name, website_url) SELECT 'Ex Nihilo', 'http://store.steampowered.com/search/?developer=Ex%20Nihilo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ex Nihilo');
INSERT INTO store_developers (name, website_url) SELECT 'Exato Games Studio', 'http://store.steampowered.com/search/?developer=Exato%20Games%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Exato Games Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Excalibur Publishing', 'http://store.steampowered.com/search/?developer=Excalibur%20Publishing' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Excalibur Publishing');
INSERT INTO store_developers (name, website_url) SELECT 'exDream', 'http://store.steampowered.com/search/?developer=exDream' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='exDream');
INSERT INTO store_developers (name, website_url) SELECT 'ExDream GmbH', 'http://store.steampowered.com/search/?developer=ExDream%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ExDream GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'Exkee', 'http://store.steampowered.com/search/?developer=Exkee' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Exkee');
INSERT INTO store_developers (name, website_url) SELECT 'EXOR Studios', 'http://store.steampowered.com/search/?developer=EXOR%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='EXOR Studios');
INSERT INTO store_developers (name, website_url) SELECT 'exosyphen studios', 'http://store.steampowered.com/search/?developer=exosyphen%20studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='exosyphen studios');
INSERT INTO store_developers (name, website_url) SELECT 'Extend Studio', 'http://store.steampowered.com/search/?developer=Extend%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Extend Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Eyebrow Interactive', 'http://store.steampowered.com/search/?developer=Eyebrow%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eyebrow Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Eyedentity Games Inc.', 'http://store.steampowered.com/search/?developer=Eyedentity%20Games%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Eyedentity Games Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Facepunch Studios', 'http://store.steampowered.com/search/?developer=Facepunch%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Facepunch Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Fakt Software', 'http://store.steampowered.com/search/?developer=Fakt%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fakt Software');
INSERT INTO store_developers (name, website_url) SELECT 'FALLEN EARTH, LLC', 'http://store.steampowered.com/search/?developer=FALLEN%20EARTH%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FALLEN EARTH, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'FarSight Studios', 'http://store.steampowered.com/search/?developer=FarSight%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FarSight Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Fatshark', 'http://store.steampowered.com/search/?developer=Fatshark' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fatshark');
INSERT INTO store_developers (name, website_url) SELECT 'Feral Interactive (Linux)', 'https://store.steampowered.com/developer/feralinteractive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Feral Interactive (Linux)');
INSERT INTO store_developers (name, website_url) SELECT 'Feral Interactive (Mac)', 'https://store.steampowered.com/search/?developer=Feral%20Interactive%20%28Mac%29' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Feral Interactive (Mac)');
INSERT INTO store_developers (name, website_url) SELECT 'Final Boss Entertainment', 'http://store.steampowered.com/search/?developer=Final%20Boss%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Final Boss Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Final Form Games', 'http://store.steampowered.com/search/?developer=Final%20Form%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Final Form Games');
INSERT INTO store_developers (name, website_url) SELECT 'Finn Morgan', 'http://store.steampowered.com/search/?developer=Finn%20Morgan' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Finn Morgan');
INSERT INTO store_developers (name, website_url) SELECT 'Firaxis', 'http://store.steampowered.com/search/?developer=Firaxis' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Firaxis');
INSERT INTO store_developers (name, website_url) SELECT 'Firaxis Games', 'http://store.steampowered.com/search/?developer=Firaxis%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Firaxis Games');
INSERT INTO store_developers (name, website_url) SELECT 'Fire Hose Games', 'http://store.steampowered.com/search/?developer=Fire%20Hose%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fire Hose Games');
INSERT INTO store_developers (name, website_url) SELECT 'Firearms Team', NULL FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Firearms Team');
INSERT INTO store_developers (name, website_url) SELECT 'Firebrand Games', 'http://store.steampowered.com/search/?developer=Firebrand%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Firebrand Games');
INSERT INTO store_developers (name, website_url) SELECT 'Firedance Games', 'http://store.steampowered.com/search/?developer=Firedance%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Firedance Games');
INSERT INTO store_developers (name, website_url) SELECT 'FireFly Studios', 'http://store.steampowered.com/search/?developer=FireFly%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FireFly Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Firemint', 'http://store.steampowered.com/search/?developer=Firemint' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Firemint');
INSERT INTO store_developers (name, website_url) SELECT 'FireSky', 'http://store.steampowered.com/search/?developer=FireSky' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FireSky');
INSERT INTO store_developers (name, website_url) SELECT 'Fish Factory Games', 'http://store.steampowered.com/search/?developer=Fish%20Factory%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fish Factory Games');
INSERT INTO store_developers (name, website_url) SELECT 'Fishcow Studio', 'http://store.steampowered.com/search/?developer=Fishcow%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fishcow Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Fishlabs Entertainment GmbH', 'http://store.steampowered.com/search/?developer=Fishlabs%20Entertainment%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fishlabs Entertainment GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'FIX Korea', 'http://store.steampowered.com/search/?developer=FIX%20Korea' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FIX Korea');
INSERT INTO store_developers (name, website_url) SELECT 'Flashcube Studios', 'http://store.steampowered.com/search/?developer=Flashcube%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Flashcube Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Flat Software', 'http://store.steampowered.com/search/?developer=Flat%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Flat Software');
INSERT INTO store_developers (name, website_url) SELECT 'Flippfly LLC', 'http://store.steampowered.com/search/?developer=Flippfly%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Flippfly LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Flying Lab Software', 'http://store.steampowered.com/search/?developer=Flying%20Lab%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Flying Lab Software');
INSERT INTO store_developers (name, website_url) SELECT 'Flying Wild Hog', 'http://store.steampowered.com/search/?developer=Flying%20Wild%20Hog' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Flying Wild Hog');
INSERT INTO store_developers (name, website_url) SELECT 'Flyleap Studios Pty. Ltd.', 'http://store.steampowered.com/search/?developer=Flyleap%20Studios%20Pty.%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Flyleap Studios Pty. Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Focus Home Interactive', 'http://store.steampowered.com/search/?developer=Focus%20Home%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Focus Home Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Forever Entertainment S. A.', 'http://store.steampowered.com/search/?developer=Forever%20Entertainment%20S.%20A.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Forever Entertainment S. A.');
INSERT INTO store_developers (name, website_url) SELECT 'Fortress Forever Team', 'http://store.steampowered.com/search/?developer=Fortress%20Forever%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fortress Forever Team');
INSERT INTO store_developers (name, website_url) SELECT 'Fragment Production Ltd', 'http://store.steampowered.com/search/?developer=Fragment%20Production%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fragment Production Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Francisco Téllez de Meneses', 'http://store.steampowered.com/search/?developer=Francisco%20T%C3%A9llez%20de%20Meneses' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Francisco Téllez de Meneses');
INSERT INTO store_developers (name, website_url) SELECT 'FreakZone Games', 'http://store.steampowered.com/search/?developer=FreakZone%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FreakZone Games');
INSERT INTO store_developers (name, website_url) SELECT 'Free Radical Design', 'http://store.steampowered.com/search/?developer=Free%20Radical%20Design' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Free Radical Design');
INSERT INTO store_developers (name, website_url) SELECT 'Freebird Games', 'http://store.steampowered.com/search/?developer=Freebird%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Freebird Games');
INSERT INTO store_developers (name, website_url) SELECT 'Freedom Factory', 'http://store.steampowered.com/search/?developer=Freedom%20Factory' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Freedom Factory');
INSERT INTO store_developers (name, website_url) SELECT 'Freegamer', 'http://store.steampowered.com/search/?developer=Freegamer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Freegamer');
INSERT INTO store_developers (name, website_url) SELECT 'Freeze Tag Inc.', 'http://store.steampowered.com/search/?developer=Freeze%20Tag%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Freeze Tag Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Frictional Games', 'http://store.steampowered.com/search/?developer=Frictional%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frictional Games');
INSERT INTO store_developers (name, website_url) SELECT 'Frima', 'http://store.steampowered.com/search/?developer=Frima' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frima');
INSERT INTO store_developers (name, website_url) SELECT 'Frima Studio', 'http://store.steampowered.com/search/?developer=Frima%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frima Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Frog City Software', 'http://store.steampowered.com/search/?developer=Frog%20City%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frog City Software');
INSERT INTO store_developers (name, website_url) SELECT 'Frogames', 'http://store.steampowered.com/search/?developer=Frogames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frogames');
INSERT INTO store_developers (name, website_url) SELECT 'Frogwares', 'http://store.steampowered.com/search/?developer=Frogwares' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frogwares');
INSERT INTO store_developers (name, website_url) SELECT 'FromSoftware', 'http://store.steampowered.com/search/?developer=FromSoftware' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FromSoftware');
INSERT INTO store_developers (name, website_url) SELECT 'Frontier', 'http://store.steampowered.com/search/?developer=Frontier' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frontier');
INSERT INTO store_developers (name, website_url) SELECT 'Frontline Force Team', 'http://store.steampowered.com/search/?developer=Frontline%20Force%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frontline Force Team');
INSERT INTO store_developers (name, website_url) SELECT 'Frozenbyte', 'http://store.steampowered.com/search/?developer=Frozenbyte' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Frozenbyte');
INSERT INTO store_developers (name, website_url) SELECT 'Fuel Entertainment', 'http://store.steampowered.com/search/?developer=Fuel%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fuel Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Full Control / WIT Entertainment', 'http://store.steampowered.com/search/?developer=Full%20Control%20%2F%20WIT%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Full Control / WIT Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Full Control Studios', 'http://store.steampowered.com/search/?developer=Full%20Control%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Full Control Studios');
INSERT INTO store_developers (name, website_url) SELECT 'FullPowerSideAttack.com', 'http://store.steampowered.com/search/?developer=FullPowerSideAttack.com' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FullPowerSideAttack.com');
INSERT INTO store_developers (name, website_url) SELECT 'Fun Labs', 'http://store.steampowered.com/search/?developer=Fun%20Labs' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Fun Labs');
INSERT INTO store_developers (name, website_url) SELECT 'Funcom', 'http://store.steampowered.com/search/?developer=Funcom' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Funcom');
INSERT INTO store_developers (name, website_url) SELECT 'Funkitron', 'http://store.steampowered.com/search/?developer=Funkitron' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Funkitron');
INSERT INTO store_developers (name, website_url) SELECT 'Future Studios', 'http://store.steampowered.com/search/?developer=Future%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Future Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Futuremark', 'http://store.steampowered.com/search/?developer=Futuremark' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Futuremark');
INSERT INTO store_developers (name, website_url) SELECT 'Futuremark Games Studio', 'http://store.steampowered.com/search/?developer=Futuremark%20Games%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Futuremark Games Studio');
INSERT INTO store_developers (name, website_url) SELECT 'FuturLab', 'http://store.steampowered.com/search/?developer=FuturLab' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='FuturLab');
INSERT INTO store_developers (name, website_url) SELECT 'G-Boot Games', 'http://store.steampowered.com/search/?developer=G-Boot%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='G-Boot Games');
INSERT INTO store_developers (name, website_url) SELECT 'G-Trax', 'http://store.steampowered.com/search/?developer=G-Trax' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='G-Trax');
INSERT INTO store_developers (name, website_url) SELECT 'G-Trax Simulation', 'http://store.steampowered.com/search/?developer=G-Trax%20Simulation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='G-Trax Simulation');
INSERT INTO store_developers (name, website_url) SELECT 'G-TraX Simulations', 'http://store.steampowered.com/search/?developer=G-TraX%20Simulations' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='G-TraX Simulations');
INSERT INTO store_developers (name, website_url) SELECT 'G3 Community Patch Team', 'http://store.steampowered.com/search/?developer=G3%20Community%20Patch%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='G3 Community Patch Team');
INSERT INTO store_developers (name, website_url) SELECT 'G5 Entertainment', 'http://store.steampowered.com/search/?developer=G5%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='G5 Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Gabriel Entertainment', 'http://store.steampowered.com/search/?developer=Gabriel%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gabriel Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Gaijin Entertainment', 'http://store.steampowered.com/search/?developer=Gaijin%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gaijin Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Gaijin Entertainment Corporation', 'http://store.steampowered.com/search/?developer=Gaijin%20Entertainment%20Corporation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gaijin Entertainment Corporation');
INSERT INTO store_developers (name, website_url) SELECT 'Gaijin Games', 'http://store.steampowered.com/search/?developer=Gaijin%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gaijin Games');
INSERT INTO store_developers (name, website_url) SELECT 'Galactic Cafe', 'http://store.steampowered.com/search/?developer=Galactic%20Cafe' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Galactic Cafe');
INSERT INTO store_developers (name, website_url) SELECT 'Game Distillery s.r.o.', 'http://store.steampowered.com/search/?developer=Game%20Distillery%20s.r.o.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Game Distillery s.r.o.');
INSERT INTO store_developers (name, website_url) SELECT 'Gamebryo', 'http://store.steampowered.com/search/?developer=Gamebryo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gamebryo');
INSERT INTO store_developers (name, website_url) SELECT 'Gamepot Inc', 'http://store.steampowered.com/search/?developer=Gamepot%20Inc%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gamepot Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Gamerizon', 'http://store.steampowered.com/search/?developer=Gamerizon' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gamerizon');
INSERT INTO store_developers (name, website_url) SELECT 'Games Distillery s.r.o.', 'http://store.steampowered.com/search/?developer=Games%20Distillery%20s.r.o.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Games Distillery s.r.o.');
INSERT INTO store_developers (name, website_url) SELECT 'Games Faction', 'http://store.steampowered.com/search/?developer=Games%20Faction' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Games Faction');
INSERT INTO store_developers (name, website_url) SELECT 'Games Farm', 'http://store.steampowered.com/search/?developer=Games%20Farm' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Games Farm');
INSERT INTO store_developers (name, website_url) SELECT 'Games Farm s.r.o.', 'http://store.steampowered.com/search/?developer=Games%20Farm%20s.r.o.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Games Farm s.r.o.');
INSERT INTO store_developers (name, website_url) SELECT 'Games Foundry', 'http://store.steampowered.com/search/?developer=Games%20Foundry' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Games Foundry');
INSERT INTO store_developers (name, website_url) SELECT 'Gaming Minds', 'http://store.steampowered.com/search/?developer=Gaming%20Minds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gaming Minds');
INSERT INTO store_developers (name, website_url) SELECT 'Gaming Minds Studios', 'http://store.steampowered.com/search/?developer=Gaming%20Minds%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gaming Minds Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Garry', 'http://store.steampowered.com/search/?developer=Garry' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Garry');
INSERT INTO store_developers (name, website_url) SELECT 'Gas Powered Games', 'http://store.steampowered.com/search/?developer=Gas%20Powered%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gas Powered Games');
INSERT INTO store_developers (name, website_url) SELECT 'Gaslamp Games, Inc.', 'http://store.steampowered.com/search/?developer=Gaslamp%20Games%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gaslamp Games, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Gazillion Entertainment', 'http://store.steampowered.com/search/?developer=Gazillion%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gazillion Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Gearbox Software', 'http://store.steampowered.com/search/?developer=Gearbox%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gearbox Software');
INSERT INTO store_developers (name, website_url) SELECT 'Geeta Games', 'http://store.steampowered.com/search/?developer=Geeta%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Geeta Games');
INSERT INTO store_developers (name, website_url) SELECT 'General Arcade', 'http://store.steampowered.com/search/?developer=General%20Arcade' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='General Arcade');
INSERT INTO store_developers (name, website_url) SELECT 'Geniaware Srl', 'http://store.steampowered.com/search/?developer=Geniaware%20Srl' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Geniaware Srl');
INSERT INTO store_developers (name, website_url) SELECT 'Geoff Keighley', 'http://store.steampowered.com/search/?developer=Geoff%20Keighley' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Geoff Keighley');
INSERT INTO store_developers (name, website_url) SELECT 'German Railroads', 'http://store.steampowered.com/search/?developer=German%20Railroads' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='German Railroads');
INSERT INTO store_developers (name, website_url) SELECT 'GFI Russia', 'http://store.steampowered.com/search/?developer=GFI%20Russia' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='GFI Russia');
INSERT INTO store_developers (name, website_url) SELECT 'Ghostlight', 'http://store.steampowered.com/search/?developer=Ghostlight' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ghostlight');
INSERT INTO store_developers (name, website_url) SELECT 'Giant Army', 'http://store.steampowered.com/search/?developer=Giant%20Army' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Giant Army');
INSERT INTO store_developers (name, website_url) SELECT 'Giants Software', 'http://store.steampowered.com/search/?developer=Giants%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Giants Software');
INSERT INTO store_developers (name, website_url) SELECT 'GlyphX Games', 'http://store.steampowered.com/search/?developer=GlyphX%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='GlyphX Games');
INSERT INTO store_developers (name, website_url) SELECT 'Gogii', 'http://store.steampowered.com/search/?developer=Gogii' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gogii');
INSERT INTO store_developers (name, website_url) SELECT 'Gogii Games', 'http://store.steampowered.com/search/?developer=Gogii%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gogii Games');
INSERT INTO store_developers (name, website_url) SELECT 'Gogiii', 'http://store.steampowered.com/search/?developer=Gogiii' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gogiii');
INSERT INTO store_developers (name, website_url) SELECT 'Going Loud Studios', 'http://store.steampowered.com/search/?developer=Going%20Loud%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Going Loud Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Goldhawk Interactive', 'http://store.steampowered.com/search/?developer=Goldhawk%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Goldhawk Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Golgoth Studio', 'http://store.steampowered.com/search/?developer=Golgoth%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Golgoth Studio');
INSERT INTO store_developers (name, website_url) SELECT 'GRAOUMF', 'http://store.steampowered.com/search/?developer=GRAOUMF' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='GRAOUMF');
INSERT INTO store_developers (name, website_url) SELECT 'Gravity Interactive', 'http://store.steampowered.com/search/?developer=Gravity%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gravity Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Gravity, Inc.', 'http://store.steampowered.com/search/?developer=Gravity%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gravity, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Gray Matter Studios', 'http://store.steampowered.com/search/?developer=Gray%20Matter%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gray Matter Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Greenheart Games', 'http://store.steampowered.com/search/?developer=Greenheart%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Greenheart Games');
INSERT INTO store_developers (name, website_url) SELECT 'GrendelGames', 'http://store.steampowered.com/search/?developer=GrendelGames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='GrendelGames');
INSERT INTO store_developers (name, website_url) SELECT 'GRIN', 'http://store.steampowered.com/search/?developer=GRIN' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='GRIN');
INSERT INTO store_developers (name, website_url) SELECT 'Grinding Gear Games', 'http://store.steampowered.com/search/?developer=Grinding%20Gear%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Grinding Gear Games');
INSERT INTO store_developers (name, website_url) SELECT 'GSC Game World', 'http://store.steampowered.com/search/?developer=GSC%20Game%20World' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='GSC Game World');
INSERT INTO store_developers (name, website_url) SELECT 'Gunnar Games, Inc.', 'http://store.steampowered.com/search/?developer=Gunnar%20Games%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Gunnar Games, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Haemimont Games', 'http://store.steampowered.com/search/?developer=Haemimont%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Haemimont Games');
INSERT INTO store_developers (name, website_url) SELECT 'Haggard Games', 'http://store.steampowered.com/search/?developer=Haggard%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Haggard Games');
INSERT INTO store_developers (name, website_url) SELECT 'Halycon Media GmbH & Co. KG', 'http://store.steampowered.com/search/?developer=Halycon%20Media%20GmbH%20%26%20Co.%20KG' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Halycon Media GmbH & Co. KG');
INSERT INTO store_developers (name, website_url) SELECT 'Hammerpoint Interactive', 'http://store.steampowered.com/search/?developer=Hammerpoint%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hammerpoint Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Hanako Games', 'http://store.steampowered.com/search/?developer=Hanako%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hanako Games');
INSERT INTO store_developers (name, website_url) SELECT 'Handyman Studios', 'http://store.steampowered.com/search/?developer=Handyman%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Handyman Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Harebrained Schemes', 'http://store.steampowered.com/search/?developer=Harebrained%20Schemes' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Harebrained Schemes');
INSERT INTO store_developers (name, website_url) SELECT 'Harvester Games', 'http://store.steampowered.com/search/?developer=Harvester%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Harvester Games');
INSERT INTO store_developers (name, website_url) SELECT 'Hashbang Games', 'http://store.steampowered.com/search/?developer=Hashbang%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hashbang Games');
INSERT INTO store_developers (name, website_url) SELECT 'Hassey Enterprises, Inc.', 'http://store.steampowered.com/search/?developer=Hassey%20Enterprises%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hassey Enterprises, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Hazardous Software Inc.', 'http://store.steampowered.com/search/?developer=Hazardous%20Software%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hazardous Software Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Headfirst Productions', 'http://store.steampowered.com/search/?developer=Headfirst%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Headfirst Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Headup Games', 'http://store.steampowered.com/search/?developer=Headup%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Headup Games');
INSERT INTO store_developers (name, website_url) SELECT 'Headup Games / Crenetic', 'http://store.steampowered.com/search/?developer=Headup%20Games%20%2F%20Crenetic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Headup Games / Crenetic');
INSERT INTO store_developers (name, website_url) SELECT 'Heatwave Interactive', 'http://store.steampowered.com/search/?developer=Heatwave%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Heatwave Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Heavy Iron Studios', 'http://store.steampowered.com/search/?developer=Heavy%20Iron%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Heavy Iron Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Hello Games', 'http://store.steampowered.com/search/?developer=Hello%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hello Games');
INSERT INTO store_developers (name, website_url) SELECT 'Hemisphere Games', 'http://store.steampowered.com/search/?developer=Hemisphere%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hemisphere Games');
INSERT INTO store_developers (name, website_url) SELECT 'Her Interactive', 'http://store.steampowered.com/search/?developer=Her%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Her Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Her Interactive, Inc.', 'http://store.steampowered.com/search/?developer=Her%20Interactive%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Her Interactive, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Hermitworks Entertainment', 'http://store.steampowered.com/search/?developer=Hermitworks%20Entertainment%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hermitworks Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Hi-Rez Studios', 'http://store.steampowered.com/search/?developer=Hi-Rez%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hi-Rez Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Hidden Path Entertainment', 'http://store.steampowered.com/search/?developer=Hidden%20Path%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hidden Path Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Hidden Path Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Hidden%20Path%20Entertainment%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hidden Path Entertainment, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Hidden Valley', 'http://store.steampowered.com/search/?developer=Hidden%20Valley' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hidden Valley');
INSERT INTO store_developers (name, website_url) SELECT 'Hidden: Source Team', 'http://store.steampowered.com/search/?developer=Hidden%3A%20Source%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hidden: Source Team');
INSERT INTO store_developers (name, website_url) SELECT 'High Moon Studios', 'http://store.steampowered.com/search/?developer=High%20Moon%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='High Moon Studios');
INSERT INTO store_developers (name, website_url) SELECT 'High Voltage Software', 'http://store.steampowered.com/search/?developer=High%20Voltage%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='High Voltage Software');
INSERT INTO store_developers (name, website_url) SELECT 'Hip Soft', 'http://store.steampowered.com/search/?developer=Hip%20Soft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hip Soft');
INSERT INTO store_developers (name, website_url) SELECT 'Hitbox Team', 'http://store.steampowered.com/search/?developer=Hitbox%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hitbox Team');
INSERT INTO store_developers (name, website_url) SELECT 'Hitcents', 'http://store.steampowered.com/search/?developer=Hitcents' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hitcents');
INSERT INTO store_developers (name, website_url) SELECT 'HL2:CTF Team', 'http://store.steampowered.com/search/?developer=HL2%3ACTF%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='HL2:CTF Team');
INSERT INTO store_developers (name, website_url) SELECT 'Homegrown Games', 'http://store.steampowered.com/search/?developer=Homegrown%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Homegrown Games');
INSERT INTO store_developers (name, website_url) SELECT 'Honeyslug', 'http://store.steampowered.com/search/?developer=Honeyslug' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Honeyslug');
INSERT INTO store_developers (name, website_url) SELECT 'Hothead Games', 'http://store.steampowered.com/search/?developer=Hothead%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hothead Games');
INSERT INTO store_developers (name, website_url) SELECT 'Human Head Studios', 'http://store.steampowered.com/search/?developer=Human%20Head%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Human Head Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Humanhead Studios', 'http://store.steampowered.com/search/?developer=Humanhead%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Humanhead Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Humble Hearts LLC', 'http://store.steampowered.com/search/?developer=Humble%20Hearts%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Humble Hearts LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Hydravision Entertainment', 'http://store.steampowered.com/search/?developer=Hydravision%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Hydravision Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'HyperSloth', 'http://store.steampowered.com/search/?developer=HyperSloth' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='HyperSloth');
INSERT INTO store_developers (name, website_url) SELECT 'I Sioux Game Productions B.V.', 'http://store.steampowered.com/search/?developer=I%20Sioux%20Game%20Productions%20B.V.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='I Sioux Game Productions B.V.');
INSERT INTO store_developers (name, website_url) SELECT 'I-deal Games', 'http://store.steampowered.com/search/?developer=I-deal%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='I-deal Games');
INSERT INTO store_developers (name, website_url) SELECT 'I-Illusions', 'http://store.steampowered.com/search/?developer=I-Illusions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='I-Illusions');
INSERT INTO store_developers (name, website_url) SELECT 'I.O.S. Team', 'http://store.steampowered.com/search/?developer=I.O.S.%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='I.O.S. Team');
INSERT INTO store_developers (name, website_url) SELECT 'Ian Campbell', 'http://store.steampowered.com/search/?developer=Ian%20Campbell' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ian Campbell');
INSERT INTO store_developers (name, website_url) SELECT 'Icarus Studios, Inc.', 'http://store.steampowered.com/search/?developer=Icarus%20Studios%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Icarus Studios, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Ice-pick Lodge', 'http://store.steampowered.com/search/?developer=Ice-pick%20Lodge' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ice-pick Lodge');
INSERT INTO store_developers (name, website_url) SELECT 'Icehole Games', 'http://store.steampowered.com/search/?developer=Icehole%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Icehole Games');
INSERT INTO store_developers (name, website_url) SELECT 'id Software', 'http://store.steampowered.com/search/?developer=id%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='id Software');
INSERT INTO store_developers (name, website_url) SELECT 'Ideas Pad', 'http://store.steampowered.com/search/?developer=Ideas%20Pad' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ideas Pad');
INSERT INTO store_developers (name, website_url) SELECT 'Illfonic', 'http://store.steampowered.com/search/?developer=Illfonic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Illfonic');
INSERT INTO store_developers (name, website_url) SELECT 'Illusion Softworks', 'http://store.steampowered.com/search/?developer=Illusion%20Softworks' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Illusion Softworks');
INSERT INTO store_developers (name, website_url) SELECT 'Illwinter Game Design', 'http://store.steampowered.com/search/?developer=Illwinter%20Game%20Design' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Illwinter Game Design');
INSERT INTO store_developers (name, website_url) SELECT 'Image&Form', 'http://store.steampowered.com/search/?developer=Image%26amp%3BForm' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Image&Form');
INSERT INTO store_developers (name, website_url) SELECT 'ImagineEngline', 'http://store.steampowered.com/search/?developer=ImagineEngline' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ImagineEngline');
INSERT INTO store_developers (name, website_url) SELECT 'Imba Entertainment', 'http://store.steampowered.com/search/?developer=Imba%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Imba Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Impromptu Games', 'http://store.steampowered.com/search/?developer=Impromptu%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Impromptu Games');
INSERT INTO store_developers (name, website_url) SELECT 'Incinerator Studios', 'http://store.steampowered.com/search/?developer=Incinerator%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Incinerator Studios');
INSERT INTO store_developers (name, website_url) SELECT 'increpare games', 'http://store.steampowered.com/search/?developer=increpare%20games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='increpare games');
INSERT INTO store_developers (name, website_url) SELECT 'Independent Programmist Group', 'http://store.steampowered.com/search/?developer=Independent%20Programmist%20Group' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Independent Programmist Group');
INSERT INTO store_developers (name, website_url) SELECT 'Indie Stone Studios', 'http://store.steampowered.com/search/?developer=Indie%20Stone%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Indie Stone Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Infinite Interactive', 'http://store.steampowered.com/search/?developer=Infinite%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Infinite Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Infinite Monkeys', 'http://store.steampowered.com/search/?developer=Infinite%20Monkeys' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Infinite Monkeys');
INSERT INTO store_developers (name, website_url) SELECT 'Infinity Ward', 'http://store.steampowered.com/search/?developer=Infinity%20Ward' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Infinity Ward');
INSERT INTO store_developers (name, website_url) SELECT 'inner seas', 'http://store.steampowered.com/search/?developer=inner%20seas' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='inner seas');
INSERT INTO store_developers (name, website_url) SELECT 'InnoGlow', 'http://store.steampowered.com/search/?developer=InnoGlow' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='InnoGlow');
INSERT INTO store_developers (name, website_url) SELECT 'Ino-Co', 'http://store.steampowered.com/search/?developer=Ino-Co' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ino-Co');
INSERT INTO store_developers (name, website_url) SELECT 'Ino-Co Plus', 'http://store.steampowered.com/search/?developer=Ino-Co%20Plus' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ino-Co Plus');
INSERT INTO store_developers (name, website_url) SELECT 'InoCo', 'http://store.steampowered.com/search/?developer=InoCo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='InoCo');
INSERT INTO store_developers (name, website_url) SELECT 'Insects Infestation Team', 'http://store.steampowered.com/search/?developer=Insects%20Infestation%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Insects Infestation Team');
INSERT INTO store_developers (name, website_url) SELECT 'Insurgency Team', 'http://store.steampowered.com/search/?developer=Insurgency%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Insurgency Team');
INSERT INTO store_developers (name, website_url) SELECT 'Interceptor Entertainment', 'http://store.steampowered.com/search/?developer=Interceptor%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Interceptor Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Interdimensional Games Inc', 'http://store.steampowered.com/search/?developer=Interdimensional%20Games%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Interdimensional Games Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Interplay Inc.', 'http://store.steampowered.com/search/?developer=Interplay%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Interplay Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'InterWave Studios', 'http://store.steampowered.com/search/?developer=InterWave%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='InterWave Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Intoxicate Studios', 'http://store.steampowered.com/search/?developer=Intoxicate%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Intoxicate Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Introversion', 'http://store.steampowered.com/search/?developer=Introversion' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Introversion');
INSERT INTO store_developers (name, website_url) SELECT 'Introversion Software', 'http://store.steampowered.com/search/?developer=Introversion%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Introversion Software');
INSERT INTO store_developers (name, website_url) SELECT 'Invent4 Entertainment', 'http://store.steampowered.com/search/?developer=Invent4%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Invent4 Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Inventive Dingo', 'http://store.steampowered.com/search/?developer=Inventive%20Dingo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Inventive Dingo');
INSERT INTO store_developers (name, website_url) SELECT 'inXile Entertainment', 'http://store.steampowered.com/search/?developer=inXile%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='inXile Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'inXile Entertainment, inc.', 'http://store.steampowered.com/search/?developer=inXile%20Entertainment%2C%20inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='inXile Entertainment, inc.');
INSERT INTO store_developers (name, website_url) SELECT 'IO Interactive', 'http://store.steampowered.com/search/?developer=IO%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='IO Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Iocaine Studios', 'http://store.steampowered.com/search/?developer=Iocaine%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Iocaine Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Ion Storm', 'http://store.steampowered.com/search/?developer=Ion%20Storm' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ion Storm');
INSERT INTO store_developers (name, website_url) SELECT 'IonFX', 'http://store.steampowered.com/search/?developer=IonFX' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='IonFX');
INSERT INTO store_developers (name, website_url) SELECT 'IPACS', 'http://store.steampowered.com/search/?developer=IPACS' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='IPACS');
INSERT INTO store_developers (name, website_url) SELECT 'iPi Soft', 'http://store.steampowered.com/search/?developer=iPi%20Soft%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='iPi Soft');
INSERT INTO store_developers (name, website_url) SELECT 'iQ212', 'http://store.steampowered.com/search/?developer=iQ212' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='iQ212');
INSERT INTO store_developers (name, website_url) SELECT 'Iridium Studios', 'http://store.steampowered.com/search/?developer=Iridium%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Iridium Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Iron Galaxy Studios', 'http://store.steampowered.com/search/?developer=Iron%20Galaxy%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Iron Galaxy Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Iron Horse House', 'http://store.steampowered.com/search/?developer=Iron%20Horse%20House' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Iron Horse House');
INSERT INTO store_developers (name, website_url) SELECT 'Iron Lore Entertainment', 'http://store.steampowered.com/search/?developer=Iron%20Lore%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Iron Lore Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Iron Tower Studio', 'http://store.steampowered.com/search/?developer=Iron%20Tower%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Iron Tower Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Ironclad Games', 'http://store.steampowered.com/search/?developer=Ironclad%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ironclad Games');
INSERT INTO store_developers (name, website_url) SELECT 'Irrational Games', 'http://store.steampowered.com/search/?developer=Irrational%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Irrational Games');
INSERT INTO store_developers (name, website_url) SELECT 'ISOTX', 'http://store.steampowered.com/search/?developer=ISOTX' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ISOTX');
INSERT INTO store_developers (name, website_url) SELECT 'iWin', 'http://store.steampowered.com/search/?developer=iWin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='iWin');
INSERT INTO store_developers (name, website_url) SELECT 'Jagex Limited', 'http://store.steampowered.com/search/?developer=Jagex%20Limited' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Jagex Limited');
INSERT INTO store_developers (name, website_url) SELECT 'Jason Rohrer', 'http://store.steampowered.com/search/?developer=Jason%20Rohrer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Jason Rohrer');
INSERT INTO store_developers (name, website_url) SELECT 'Jasper Byrne', 'http://store.steampowered.com/search/?developer=Jasper%20Byrne' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Jasper Byrne');
INSERT INTO store_developers (name, website_url) SELECT 'JC2-MP Team', 'http://store.steampowered.com/search/?developer=JC2-MP%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='JC2-MP Team');
INSERT INTO store_developers (name, website_url) SELECT 'Jellyvision', 'http://store.steampowered.com/search/?developer=Jellyvision' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Jellyvision');
INSERT INTO store_developers (name, website_url) SELECT 'Jet Set Games', 'http://store.steampowered.com/search/?developer=Jet%20Set%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Jet Set Games');
INSERT INTO store_developers (name, website_url) SELECT 'Jigxor', 'http://store.steampowered.com/search/?developer=Jigxor' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Jigxor');
INSERT INTO store_developers (name, website_url) SELECT 'Jim Guthrie', 'http://store.steampowered.com/search/?developer=Jim%20Guthrie' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Jim Guthrie');
INSERT INTO store_developers (name, website_url) SELECT 'Joakim Sandberg', 'http://store.steampowered.com/search/?developer=Joakim%20Sandberg' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Joakim Sandberg');
INSERT INTO store_developers (name, website_url) SELECT 'Joju Games', 'http://store.steampowered.com/search/?developer=Joju%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Joju Games');
INSERT INTO store_developers (name, website_url) SELECT 'Joshua Neurnberger', 'http://store.steampowered.com/search/?developer=Joshua%20Neurnberger' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Joshua Neurnberger');
INSERT INTO store_developers (name, website_url) SELECT 'Joshyy', 'http://store.steampowered.com/search/?developer=Joshyy' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Joshyy');
INSERT INTO store_developers (name, website_url) SELECT 'JoWooD Entertainment, DreamCatcher', 'http://store.steampowered.com/search/?developer=JoWooD%20Entertainment%2C%20DreamCatcher' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='JoWooD Entertainment, DreamCatcher');
INSERT INTO store_developers (name, website_url) SELECT 'JoWooD Vienna', 'http://store.steampowered.com/search/?developer=JoWooD%20Vienna' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='JoWooD Vienna');
INSERT INTO store_developers (name, website_url) SELECT 'Juice Games', 'http://store.steampowered.com/search/?developer=Juice%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Juice Games');
INSERT INTO store_developers (name, website_url) SELECT 'Just Trains', 'http://store.steampowered.com/search/?developer=Just%20Trains' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Just Trains');
INSERT INTO store_developers (name, website_url) SELECT 'Kaos Studios', 'http://store.steampowered.com/search/?developer=Kaos%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kaos Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Katauri Interactive', 'http://store.steampowered.com/search/?developer=Katauri%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Katauri Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'KatGames', 'http://store.steampowered.com/search/?developer=KatGames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='KatGames');
INSERT INTO store_developers (name, website_url) SELECT 'KDV Games', 'http://store.steampowered.com/search/?developer=KDV%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='KDV Games');
INSERT INTO store_developers (name, website_url) SELECT 'Keen Software House', 'http://store.steampowered.com/search/?developer=Keen%20Software%20House' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Keen Software House');
INSERT INTO store_developers (name, website_url) SELECT 'Keith Ross', 'http://store.steampowered.com/search/?developer=Keith%20Ross' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Keith Ross');
INSERT INTO store_developers (name, website_url) SELECT 'Kerberos Productions', 'http://store.steampowered.com/search/?developer=Kerberos%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kerberos Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Kerberos Productions Inc.', 'http://store.steampowered.com/search/?developer=Kerberos%20Productions%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kerberos Productions Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Kerberos Studios', 'http://store.steampowered.com/search/?developer=Kerberos%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kerberos Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Kheops Studio', 'http://store.steampowered.com/search/?developer=Kheops%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kheops Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Killhouse Games', 'http://store.steampowered.com/search/?developer=Killhouse%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Killhouse Games');
INSERT INTO store_developers (name, website_url) SELECT 'Killspace Entertainment', 'http://store.steampowered.com/search/?developer=Killspace%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Killspace Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'KING Art', 'http://store.steampowered.com/search/?developer=KING%20Art' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='KING Art');
INSERT INTO store_developers (name, website_url) SELECT 'Kiz Studios', 'http://store.steampowered.com/search/?developer=Kiz%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kiz Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Klei Entertainment', 'http://store.steampowered.com/search/?developer=Klei%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Klei Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Klei Entertainment Inc.', 'http://store.steampowered.com/search/?developer=Klei%20Entertainment%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Klei Entertainment Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Kloonigames', 'http://store.steampowered.com/search/?developer=Kloonigames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kloonigames');
INSERT INTO store_developers (name, website_url) SELECT 'Koboldgames', 'http://store.steampowered.com/search/?developer=Koboldgames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Koboldgames');
INSERT INTO store_developers (name, website_url) SELECT 'KOG', 'http://store.steampowered.com/search/?developer=KOG' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='KOG');
INSERT INTO store_developers (name, website_url) SELECT 'Kokakiki', 'http://store.steampowered.com/search/?developer=Kokakiki' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kokakiki');
INSERT INTO store_developers (name, website_url) SELECT 'Konami Digital Entertainment Co., Ltd.', 'http://store.steampowered.com/search/?developer=Konami%20Digital%20Entertainment%20Co.%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Konami Digital Entertainment Co., Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Konstantin Koshutin', 'http://store.steampowered.com/search/?developer=Konstantin%20Koshutin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Konstantin Koshutin');
INSERT INTO store_developers (name, website_url) SELECT 'Kot in Action Creative Artel', 'http://store.steampowered.com/search/?developer=Kot%20in%20Action%20Creative%20Artel' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kot in Action Creative Artel');
INSERT INTO store_developers (name, website_url) SELECT 'KranX Productions', 'http://store.steampowered.com/search/?developer=KranX%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='KranX Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Krome Studios', 'http://store.steampowered.com/search/?developer=Krome%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Krome Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Krystian Majewski', 'http://store.steampowered.com/search/?developer=Krystian%20Majewski' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Krystian Majewski');
INSERT INTO store_developers (name, website_url) SELECT 'KTX Software', 'http://store.steampowered.com/search/?developer=KTX%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='KTX Software');
INSERT INTO store_developers (name, website_url) SELECT 'Kudosoft', 'http://store.steampowered.com/search/?developer=Kudosoft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kudosoft');
INSERT INTO store_developers (name, website_url) SELECT 'Kukouri', 'http://store.steampowered.com/search/?developer=Kukouri' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kukouri');
INSERT INTO store_developers (name, website_url) SELECT 'Kuno Interactive', 'http://store.steampowered.com/search/?developer=Kuno%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kuno Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Kunos Simulazioni', 'http://store.steampowered.com/search/?developer=Kunos%20Simulazioni' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kunos Simulazioni');
INSERT INTO store_developers (name, website_url) SELECT 'Kyle Pulver', 'http://store.steampowered.com/search/?developer=Kyle%20Pulver' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kyle Pulver');
INSERT INTO store_developers (name, website_url) SELECT 'Kylotonn Entertainment', 'http://store.steampowered.com/search/?developer=Kylotonn%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Kylotonn Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'L3O Interactive', 'http://store.steampowered.com/search/?developer=L3O%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='L3O Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Lab Zero Games', 'http://store.steampowered.com/search/?developer=Lab%20Zero%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lab Zero Games');
INSERT INTO store_developers (name, website_url) SELECT 'Lanclan Development', 'http://store.steampowered.com/search/?developer=Lanclan%20Development' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lanclan Development');
INSERT INTO store_developers (name, website_url) SELECT 'Larian Studios', 'http://store.steampowered.com/search/?developer=Larian%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Larian Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Last Day of Work', 'http://store.steampowered.com/search/?developer=Last%20Day%20of%20Work' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Last Day of Work');
INSERT INTO store_developers (name, website_url) SELECT 'Lawrence Russell', 'http://store.steampowered.com/search/?developer=Lawrence%20Russell' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lawrence Russell');
INSERT INTO store_developers (name, website_url) SELECT 'Layernet', 'http://store.steampowered.com/search/?developer=Layernet' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Layernet');
INSERT INTO store_developers (name, website_url) SELECT 'Lazy 8 Studios', 'http://store.steampowered.com/search/?developer=Lazy%208%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lazy 8 Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Legacy Interactive', 'http://store.steampowered.com/search/?developer=Legacy%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Legacy Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Legendo Entertainment AB', 'http://store.steampowered.com/search/?developer=Legendo%20Entertainment%20AB' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Legendo Entertainment AB');
INSERT INTO store_developers (name, website_url) SELECT 'Leon-Brothers', 'http://store.steampowered.com/search/?developer=Leon-Brothers' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Leon-Brothers');
INSERT INTO store_developers (name, website_url) SELECT 'Lesta Studio', 'http://store.steampowered.com/search/?developer=Lesta%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lesta Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Lesta Studios Inc', 'http://store.steampowered.com/search/?developer=Lesta%20Studios%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lesta Studios Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Level Up Labs, LLC', 'http://store.steampowered.com/search/?developer=Level%20Up%20Labs%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Level Up Labs, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Limbic Entertainment GmbH', 'http://store.steampowered.com/search/?developer=Limbic%20Entertainment%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Limbic Entertainment GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'Limbic Entertainment GmhH', 'http://store.steampowered.com/search/?developer=Limbic%20Entertainment%20GmhH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Limbic Entertainment GmhH');
INSERT INTO store_developers (name, website_url) SELECT 'Linden Lab', 'http://store.steampowered.com/search/?developer=Linden%20Lab' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Linden Lab');
INSERT INTO store_developers (name, website_url) SELECT 'Linked Dimensions', 'http://store.steampowered.com/search/?developer=Linked%20Dimensions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Linked Dimensions');
INSERT INTO store_developers (name, website_url) SELECT 'Linksolutions Ltd.', 'http://store.steampowered.com/search/?developer=Linksolutions%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Linksolutions Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Lionhead Studios', 'http://store.steampowered.com/search/?developer=Lionhead%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lionhead Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Liquid Entertainment', 'http://store.steampowered.com/search/?developer=Liquid%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Liquid Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Little Green Man Games', 'http://store.steampowered.com/search/?developer=Little%20Green%20Man%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Little Green Man Games');
INSERT INTO store_developers (name, website_url) SELECT 'Little Orbit', 'https://store.steampowered.com/search/?developer=Little%20Orbit' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Little Orbit');
INSERT INTO store_developers (name, website_url) SELECT 'Lively Ivy', 'http://store.steampowered.com/search/?developer=Lively%20Ivy' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lively Ivy');
INSERT INTO store_developers (name, website_url) SELECT 'Lizsoft', 'http://store.steampowered.com/search/?developer=Lizsoft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lizsoft');
INSERT INTO store_developers (name, website_url) SELECT 'Llamasoft LTD', 'http://store.steampowered.com/search/?developer=Llamasoft%20LTD' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Llamasoft LTD');
INSERT INTO store_developers (name, website_url) SELECT 'Lo-Fi Games', 'http://store.steampowered.com/search/?developer=Lo-Fi%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lo-Fi Games');
INSERT INTO store_developers (name, website_url) SELECT 'Logic Artists', 'http://store.steampowered.com/search/?developer=Logic%20Artists' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Logic Artists');
INSERT INTO store_developers (name, website_url) SELECT 'Longbow Games', 'http://store.steampowered.com/search/?developer=Longbow%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Longbow Games');
INSERT INTO store_developers (name, website_url) SELECT 'Longtail Studios', 'http://store.steampowered.com/search/?developer=Longtail%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Longtail Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Looking Glass Studios', 'http://store.steampowered.com/search/?developer=Looking%20Glass%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Looking Glass Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Luc Bernard', 'http://store.steampowered.com/search/?developer=Luc%20Bernard' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Luc Bernard');
INSERT INTO store_developers (name, website_url) SELECT 'Luc Bernard & SilverSphereStudios', 'http://store.steampowered.com/search/?developer=Luc%20Bernard%20%26%20SilverSphereStudios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Luc Bernard & SilverSphereStudios');
INSERT INTO store_developers (name, website_url) SELECT 'Lucas Pope and Keiko Ishizaka', 'http://store.steampowered.com/search/?developer=Lucas%20Pope%20and%20Keiko%20Ishizaka' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lucas Pope and Keiko Ishizaka');
INSERT INTO store_developers (name, website_url) SELECT 'LucasArts', 'http://store.steampowered.com/search/?developer=LucasArts' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='LucasArts');
INSERT INTO store_developers (name, website_url) SELECT 'Lucky Frame', 'http://store.steampowered.com/search/?developer=Lucky%20Frame' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lucky Frame');
INSERT INTO store_developers (name, website_url) SELECT 'Ludochip', 'http://store.steampowered.com/search/?developer=Ludochip' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ludochip');
INSERT INTO store_developers (name, website_url) SELECT 'LudoCraft Ltd.', 'http://store.steampowered.com/search/?developer=LudoCraft%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='LudoCraft Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Ludosity', 'http://store.steampowered.com/search/?developer=Ludosity' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ludosity');
INSERT INTO store_developers (name, website_url) SELECT 'Ludosity Interactive', 'http://store.steampowered.com/search/?developer=Ludosity%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ludosity Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Lukewarm Media', 'http://store.steampowered.com/search/?developer=Lukewarm%20Media' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lukewarm Media');
INSERT INTO store_developers (name, website_url) SELECT 'Luma Arcade', 'http://store.steampowered.com/search/?developer=Luma%20Arcade' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Luma Arcade');
INSERT INTO store_developers (name, website_url) SELECT 'Lunar Giant', 'http://store.steampowered.com/search/?developer=Lunar%20Giant' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Lunar Giant');
INSERT INTO store_developers (name, website_url) SELECT 'M2H', 'http://store.steampowered.com/search/?developer=M2H' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='M2H');
INSERT INTO store_developers (name, website_url) SELECT 'Mad Orange', 'http://store.steampowered.com/search/?developer=Mad%20Orange' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mad Orange');
INSERT INTO store_developers (name, website_url) SELECT 'Mad Vulture Games', 'http://store.steampowered.com/search/?developer=Mad%20Vulture%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mad Vulture Games');
INSERT INTO store_developers (name, website_url) SELECT 'MadMan Theory Games', 'http://store.steampowered.com/search/?developer=MadMan%20Theory%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MadMan Theory Games');
INSERT INTO store_developers (name, website_url) SELECT 'MadMinuteGames', 'http://store.steampowered.com/search/?developer=MadMinuteGames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MadMinuteGames');
INSERT INTO store_developers (name, website_url) SELECT 'Magic Wand', 'http://store.steampowered.com/search/?developer=Magic%20Wand' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Magic Wand');
INSERT INTO store_developers (name, website_url) SELECT 'Magical Time Bean', 'http://store.steampowered.com/search/?developer=Magical%20Time%20Bean' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Magical Time Bean');
INSERT INTO store_developers (name, website_url) SELECT 'MAGIX Software GmbH', 'http://store.steampowered.com/search/?developer=MAGIX%20Software%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MAGIX Software GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'Makivision Games', 'http://store.steampowered.com/search/?developer=Makivision%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Makivision Games');
INSERT INTO store_developers (name, website_url) SELECT 'Malfador Machinations', 'http://store.steampowered.com/search/?developer=Malfador%20Machinations' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Malfador Machinations');
INSERT INTO store_developers (name, website_url) SELECT 'Mando productions', 'http://store.steampowered.com/search/?developer=Mando%20productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mando productions');
INSERT INTO store_developers (name, website_url) SELECT 'Manic Game Studios', 'http://store.steampowered.com/search/?developer=Manic%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Manic Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'March Entertainment', 'http://store.steampowered.com/search/?developer=March%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='March Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Mark Healey', 'http://store.steampowered.com/search/?developer=Mark%20Healey' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mark Healey');
INSERT INTO store_developers (name, website_url) SELECT 'Martin Ivanov', 'http://store.steampowered.com/search/?developer=Martin%20Ivanov' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Martin Ivanov');
INSERT INTO store_developers (name, website_url) SELECT 'Mascot Entertainment', 'http://store.steampowered.com/search/?developer=Mascot%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mascot Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Massive Entertainment', 'http://store.steampowered.com/search/?developer=Massive%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Massive Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Master Creating', 'http://store.steampowered.com/search/?developer=Master%20Creating' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Master Creating');
INSERT INTO store_developers (name, website_url) SELECT 'Maxis™', 'http://store.steampowered.com/search/?developer=Maxis%E2%84%A2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Maxis™');
INSERT INTO store_developers (name, website_url) SELECT 'Med-Art', 'http://store.steampowered.com/search/?developer=Med-Art' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Med-Art');
INSERT INTO store_developers (name, website_url) SELECT 'Mediatonic', 'http://store.steampowered.com/search/?developer=Mediatonic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mediatonic');
INSERT INTO store_developers (name, website_url) SELECT 'Megadev', 'http://store.steampowered.com/search/?developer=Megadev' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Megadev');
INSERT INTO store_developers (name, website_url) SELECT 'Memetic Games', 'http://store.steampowered.com/search/?developer=Memetic%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Memetic Games');
INSERT INTO store_developers (name, website_url) SELECT 'Mercenary Technologies', 'http://store.steampowered.com/search/?developer=Mercenary%20Technologies' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mercenary Technologies');
INSERT INTO store_developers (name, website_url) SELECT 'Mercury Steam', 'http://store.steampowered.com/search/?developer=Mercury%20Steam' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mercury Steam');
INSERT INTO store_developers (name, website_url) SELECT 'MercurySteam - Climax Studios', 'http://store.steampowered.com/search/?developer=MercurySteam%20-%20Climax%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MercurySteam - Climax Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Meridian4', 'http://store.steampowered.com/search/?developer=Meridian4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Meridian4');
INSERT INTO store_developers (name, website_url) SELECT 'Merscom', 'http://store.steampowered.com/search/?developer=Merscom' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Merscom');
INSERT INTO store_developers (name, website_url) SELECT 'Meshtools', 'http://store.steampowered.com/search/?developer=Meshtools' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Meshtools');
INSERT INTO store_developers (name, website_url) SELECT 'Metamorf', 'http://store.steampowered.com/search/?developer=Metamorf' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Metamorf');
INSERT INTO store_developers (name, website_url) SELECT 'Methid Solutions', 'http://store.steampowered.com/search/?developer=Methid%20Solutions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Methid Solutions');
INSERT INTO store_developers (name, website_url) SELECT 'Metropolis Software', 'http://store.steampowered.com/search/?developer=Metropolis%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Metropolis Software');
INSERT INTO store_developers (name, website_url) SELECT 'Michael Todd Games', 'http://store.steampowered.com/search/?developer=Michael%20Todd%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Michael Todd Games');
INSERT INTO store_developers (name, website_url) SELECT 'MicroProse Software, Inc', 'http://store.steampowered.com/search/?developer=MicroProse%20Software%2C%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MicroProse Software, Inc');
INSERT INTO store_developers (name, website_url) SELECT 'Microsoft Game Studios', 'http://store.steampowered.com/search/?developer=Microsoft%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Microsoft Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Microsoft Studios', 'http://store.steampowered.com/search/?developer=Microsoft%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Microsoft Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Midway Newcastle', 'http://store.steampowered.com/search/?developer=Midway%20Newcastle' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Midway Newcastle');
INSERT INTO store_developers (name, website_url) SELECT 'mif2000', 'http://store.steampowered.com/search/?developer=mif2000' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='mif2000');
INSERT INTO store_developers (name, website_url) SELECT 'Might and Delight', 'http://store.steampowered.com/search/?developer=Might%20and%20Delight' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Might and Delight');
INSERT INTO store_developers (name, website_url) SELECT 'Mighty Rocket Studio', 'http://store.steampowered.com/search/?developer=Mighty%20Rocket%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mighty Rocket Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Mike Bithell', 'http://store.steampowered.com/search/?developer=Mike%20Bithell' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mike Bithell');
INSERT INTO store_developers (name, website_url) SELECT 'Milestone', 'http://store.steampowered.com/search/?developer=Milestone' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Milestone');
INSERT INTO store_developers (name, website_url) SELECT 'Milestone S.r.l.', 'http://store.steampowered.com/search/?developer=Milestone%20S.r.l.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Milestone S.r.l.');
INSERT INTO store_developers (name, website_url) SELECT 'Mind Over Matter Studios', 'http://store.steampowered.com/search/?developer=Mind%20Over%20Matter%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mind Over Matter Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Mindstorm Studios', 'http://store.steampowered.com/search/?developer=Mindstorm%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mindstorm Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Mindware Studios', 'http://store.steampowered.com/search/?developer=Mindware%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mindware Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Mine Loader Software Co., Ltd.', 'http://store.steampowered.com/search/?developer=Mine%20Loader%20Software%20Co.%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mine Loader Software Co., Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'MinMax Games Ltd.', 'http://store.steampowered.com/search/?developer=MinMax%20Games%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MinMax Games Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Minor Key Games', 'http://store.steampowered.com/search/?developer=Minor%20Key%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Minor Key Games');
INSERT INTO store_developers (name, website_url) SELECT 'Minority Media Inc.', 'http://store.steampowered.com/search/?developer=Minority%20Media%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Minority Media Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Misfits Attic', 'http://store.steampowered.com/search/?developer=Misfits%20Attic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Misfits Attic');
INSERT INTO store_developers (name, website_url) SELECT 'Mithis Games', 'http://store.steampowered.com/search/?developer=Mithis%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mithis Games');
INSERT INTO store_developers (name, website_url) SELECT 'Mixamo', 'http://store.steampowered.com/search/?developer=Mixamo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mixamo');
INSERT INTO store_developers (name, website_url) SELECT 'Mixed In Key', 'http://store.steampowered.com/search/?developer=Mixed%20In%20Key' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mixed In Key');
INSERT INTO store_developers (name, website_url) SELECT 'Mode 7', 'http://store.steampowered.com/search/?developer=Mode%207' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mode 7');
INSERT INTO store_developers (name, website_url) SELECT 'Modern Dream', 'http://store.steampowered.com/search/?developer=Modern%20Dream' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Modern Dream');
INSERT INTO store_developers (name, website_url) SELECT 'Momentum Digital Media Technologies', 'http://store.steampowered.com/search/?developer=Momentum%20Digital%20Media%20Technologies' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Momentum Digital Media Technologies');
INSERT INTO store_developers (name, website_url) SELECT 'Mommy''s Best Games', 'http://store.steampowered.com/search/?developer=Mommy%27s%20Best%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mommy''s Best Games');
INSERT INTO store_developers (name, website_url) SELECT 'Mondoproduction', 'http://store.steampowered.com/search/?developer=Mondoproduction' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mondoproduction');
INSERT INTO store_developers (name, website_url) SELECT 'Monochrome LLC', 'http://store.steampowered.com/search/?developer=Monochrome%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Monochrome LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Monolith', 'http://store.steampowered.com/search/?developer=Monolith' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Monolith');
INSERT INTO store_developers (name, website_url) SELECT 'Monolith Productions', 'http://store.steampowered.com/search/?developer=Monolith%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Monolith Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Monolith Productions, Inc.', 'http://store.steampowered.com/search/?developer=Monolith%20Productions%2C%20Inc.%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Monolith Productions, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Monte Cristo', 'http://store.steampowered.com/search/?developer=Monte%20Cristo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Monte Cristo');
INSERT INTO store_developers (name, website_url) SELECT 'Moonpod', 'http://store.steampowered.com/search/?developer=Moonpod' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Moonpod');
INSERT INTO store_developers (name, website_url) SELECT 'Most Wanted Entertainment', 'http://store.steampowered.com/search/?developer=Most%20Wanted%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Most Wanted Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Mountain Sheep Inc.', 'http://store.steampowered.com/search/?developer=Mountain%20Sheep%20Inc.%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mountain Sheep Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Mousechief', 'http://store.steampowered.com/search/?developer=Mousechief' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mousechief');
INSERT INTO store_developers (name, website_url) SELECT 'Mousechief Co.', 'http://store.steampowered.com/search/?developer=Mousechief%20Co.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mousechief Co.');
INSERT INTO store_developers (name, website_url) SELECT 'MR-Software GbR', 'http://store.steampowered.com/search/?developer=MR-Software%20GbR' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MR-Software GbR');
INSERT INTO store_developers (name, website_url) SELECT 'MumboJumbo', 'http://store.steampowered.com/search/?developer=MumboJumbo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MumboJumbo');
INSERT INTO store_developers (name, website_url) SELECT 'MumboJumbo, LLC', 'http://store.steampowered.com/search/?developer=MumboJumbo%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='MumboJumbo, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Murudai', 'http://store.steampowered.com/search/?developer=Murudai' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Murudai');
INSERT INTO store_developers (name, website_url) SELECT 'Muse Games', 'http://store.steampowered.com/search/?developer=Muse%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Muse Games');
INSERT INTO store_developers (name, website_url) SELECT 'Muzzy Lane', 'http://store.steampowered.com/search/?developer=Muzzy%20Lane' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Muzzy Lane');
INSERT INTO store_developers (name, website_url) SELECT 'Muzzy Lane Software', 'http://store.steampowered.com/search/?developer=Muzzy%20Lane%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Muzzy Lane Software');
INSERT INTO store_developers (name, website_url) SELECT 'Mystic Box', 'http://store.steampowered.com/search/?developer=Mystic%20Box' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mystic Box');
INSERT INTO store_developers (name, website_url) SELECT 'Mythic Entertainment', 'http://store.steampowered.com/search/?developer=Mythic%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Mythic Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'N3V Games', 'http://store.steampowered.com/search/?developer=N3V%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='N3V Games');
INSERT INTO store_developers (name, website_url) SELECT 'Nadeo', 'http://store.steampowered.com/search/?developer=Nadeo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nadeo');
INSERT INTO store_developers (name, website_url) SELECT 'Naked Sky Entertainment', 'http://store.steampowered.com/search/?developer=Naked%20Sky%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Naked Sky Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Namco', 'http://store.steampowered.com/search/?developer=Namco' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Namco');
INSERT INTO store_developers (name, website_url) SELECT 'Namco Bandai Games', 'http://store.steampowered.com/search/?developer=Namco%20Bandai%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Namco Bandai Games');
INSERT INTO store_developers (name, website_url) SELECT 'NCsoft Team Lineage II', 'http://store.steampowered.com/search/?developer=NCsoft%20Team%20Lineage%20II' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NCsoft Team Lineage II');
INSERT INTO store_developers (name, website_url) SELECT 'NCsoft® Corporation (E&G)', 'http://store.steampowered.com/search/?developer=NCsoft%C2%AE%20Corporation%20%28E%26G%29' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NCsoft® Corporation (E&G)');
INSERT INTO store_developers (name, website_url) SELECT 'NDoors', 'http://store.steampowered.com/search/?developer=NDoors' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NDoors');
INSERT INTO store_developers (name, website_url) SELECT 'Near Enough Games', 'http://store.steampowered.com/search/?developer=Near%20Enough%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Near Enough Games');
INSERT INTO store_developers (name, website_url) SELECT 'Neko Entertainment', 'http://store.steampowered.com/search/?developer=Neko%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Neko Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Nemesys Games', 'http://store.steampowered.com/search/?developer=Nemesys%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nemesys Games');
INSERT INTO store_developers (name, website_url) SELECT 'Nemesys Team Studio', 'http://store.steampowered.com/search/?developer=Nemesys%20Team%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nemesys Team Studio');
INSERT INTO store_developers (name, website_url) SELECT 'NEOCORE GAMES', 'http://store.steampowered.com/search/?developer=NEOCORE%20GAMES' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NEOCORE GAMES');
INSERT INTO store_developers (name, website_url) SELECT 'NeoCoreGames', 'http://store.steampowered.com/search/?developer=NeoCoreGames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NeoCoreGames');
INSERT INTO store_developers (name, website_url) SELECT 'Neople', 'http://store.steampowered.com/search/?developer=Neople' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Neople');
INSERT INTO store_developers (name, website_url) SELECT 'Nerve Software', 'http://store.steampowered.com/search/?developer=Nerve%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nerve Software');
INSERT INTO store_developers (name, website_url) SELECT 'NetDevil', 'http://store.steampowered.com/search/?developer=NetDevil' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NetDevil');
INSERT INTO store_developers (name, website_url) SELECT 'NetherRealm Studios', 'http://store.steampowered.com/search/?developer=NetherRealm%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NetherRealm Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Nevercenter Ltd. Co.', 'http://store.steampowered.com/search/?developer=Nevercenter%20Ltd.%20Co.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nevercenter Ltd. Co.');
INSERT INTO store_developers (name, website_url) SELECT 'Neversoft', 'http://store.steampowered.com/search/?developer=Neversoft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Neversoft');
INSERT INTO store_developers (name, website_url) SELECT 'Nevigo GmbH', 'http://store.steampowered.com/search/?developer=Nevigo%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nevigo GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'New Star Games', 'http://store.steampowered.com/search/?developer=New%20Star%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='New Star Games');
INSERT INTO store_developers (name, website_url) SELECT 'New Star Games Ltd', 'http://store.steampowered.com/search/?developer=New%20Star%20Games%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='New Star Games Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'New World Interactive', 'http://store.steampowered.com/search/?developer=New%20World%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='New World Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Nexon', 'http://store.steampowered.com/search/?developer=Nexon' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nexon');
INSERT INTO store_developers (name, website_url) SELECT 'NEXON CO., Ltd.', 'http://store.steampowered.com/search/?developer=NEXON%20CO.%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NEXON CO., Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'nFusion Interactive', 'http://store.steampowered.com/search/?developer=nFusion%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='nFusion Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'NGD Studios', 'http://store.steampowered.com/search/?developer=NGD%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NGD Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Nicalis', 'http://store.steampowered.com/search/?developer=Nicalis' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nicalis');
INSERT INTO store_developers (name, website_url) SELECT 'Nicklas Nygren', 'http://store.steampowered.com/search/?developer=Nicklas%20Nygren' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nicklas Nygren');
INSERT INTO store_developers (name, website_url) SELECT 'Nifflas'' Games', 'http://store.steampowered.com/search/?developer=Nifflas%27%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nifflas'' Games');
INSERT INTO store_developers (name, website_url) SELECT 'NIGORO', 'http://store.steampowered.com/search/?developer=NIGORO' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NIGORO');
INSERT INTO store_developers (name, website_url) SELECT 'Nihon Falcom', 'http://store.steampowered.com/search/?developer=Nihon%20Falcom' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nihon Falcom');
INSERT INTO store_developers (name, website_url) SELECT 'Nimblebit', 'http://store.steampowered.com/search/?developer=Nimblebit' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nimblebit');
INSERT INTO store_developers (name, website_url) SELECT 'Nimbly Games', 'http://store.steampowered.com/search/?developer=Nimbly%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nimbly Games');
INSERT INTO store_developers (name, website_url) SELECT 'Ninja Theory', 'http://store.steampowered.com/search/?developer=Ninja%20Theory' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ninja Theory');
INSERT INTO store_developers (name, website_url) SELECT 'Nitro Games', 'http://store.steampowered.com/search/?developer=Nitro%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nitro Games');
INSERT INTO store_developers (name, website_url) SELECT 'Nival', 'http://store.steampowered.com/search/?developer=Nival' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nival');
INSERT INTO store_developers (name, website_url) SELECT 'Nival Interactive', 'http://store.steampowered.com/search/?developer=Nival%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nival Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'No More Room in Hell Team', 'http://store.steampowered.com/search/?developer=No%20More%20Room%20in%20Hell%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='No More Room in Hell Team');
INSERT INTO store_developers (name, website_url) SELECT 'Nocturnal works', 'http://store.steampowered.com/search/?developer=Nocturnal%20works' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nocturnal works');
INSERT INTO store_developers (name, website_url) SELECT 'Nomad Games Limited', 'http://store.steampowered.com/search/?developer=Nomad%20Games%20Limited' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nomad Games Limited');
INSERT INTO store_developers (name, website_url) SELECT 'Nordic Games', 'http://store.steampowered.com/search/?developer=Nordic%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nordic Games');
INSERT INTO store_developers (name, website_url) SELECT 'North of Earth', 'http://store.steampowered.com/search/?developer=North%20of%20Earth' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='North of Earth');
INSERT INTO store_developers (name, website_url) SELECT 'Noumena Studios', 'http://store.steampowered.com/search/?developer=Noumena%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Noumena Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Noumenon Games', 'http://store.steampowered.com/search/?developer=Noumenon%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Noumenon Games');
INSERT INTO store_developers (name, website_url) SELECT 'Novacore Studios', 'http://store.steampowered.com/search/?developer=Novacore%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Novacore Studios');
INSERT INTO store_developers (name, website_url) SELECT 'NovaLogic', 'http://store.steampowered.com/search/?developer=NovaLogic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NovaLogic');
INSERT INTO store_developers (name, website_url) SELECT 'Noviy Disk', 'http://store.steampowered.com/search/?developer=Noviy%20Disk' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Noviy Disk');
INSERT INTO store_developers (name, website_url) SELECT 'NQ Games', 'http://store.steampowered.com/search/?developer=NQ%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='NQ Games');
INSERT INTO store_developers (name, website_url) SELECT 'Ntreev Soft Co., Ltd.', 'http://store.steampowered.com/search/?developer=Ntreev%20Soft%20Co.%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ntreev Soft Co., Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Ntronium Games', 'http://store.steampowered.com/search/?developer=Ntronium%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ntronium Games');
INSERT INTO store_developers (name, website_url) SELECT 'Nuclear Vision', NULL FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nuclear Vision');
INSERT INTO store_developers (name, website_url) SELECT 'Nucleosys', 'http://store.steampowered.com/search/?developer=Nucleosys' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Nucleosys');
INSERT INTO store_developers (name, website_url) SELECT 'Number None', 'http://store.steampowered.com/search/?developer=Number%20None' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Number None');
INSERT INTO store_developers (name, website_url) SELECT 'Oasis Games', 'http://store.steampowered.com/search/?developer=Oasis%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Oasis Games');
INSERT INTO store_developers (name, website_url) SELECT 'Obsidian Entertainment', 'http://store.steampowered.com/search/?developer=Obsidian%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Obsidian Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Octane Games', 'http://store.steampowered.com/search/?developer=Octane%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Octane Games');
INSERT INTO store_developers (name, website_url) SELECT 'Oddworld Inhabitants', 'http://store.steampowered.com/search/?developer=Oddworld%20Inhabitants' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Oddworld Inhabitants');
INSERT INTO store_developers (name, website_url) SELECT 'Okugi Studio', 'http://store.steampowered.com/search/?developer=Okugi%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Okugi Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Old School Games', 'http://store.steampowered.com/search/?developer=Old%20School%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Old School Games');
INSERT INTO store_developers (name, website_url) SELECT 'Olli Harjola, Otto Hantula, Tom Jubert, Carlo Castellano', 'http://store.steampowered.com/search/?developer=Olli%20Harjola%2C%20Otto%20Hantula%2C%20Tom%20Jubert%2C%20Carlo%20Castellano' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Olli Harjola, Otto Hantula, Tom Jubert, Carlo Castellano');
INSERT INTO store_developers (name, website_url) SELECT 'Online Warmongers Group Inc.', 'http://store.steampowered.com/search/?developer=Online%20Warmongers%20Group%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Online Warmongers Group Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Oovee Entertaiment', 'http://store.steampowered.com/search/?developer=Oovee%20Entertaiment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Oovee Entertaiment');
INSERT INTO store_developers (name, website_url) SELECT 'Oovee Entertainment', 'http://store.steampowered.com/search/?developer=Oovee%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Oovee Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Oovee Simulation', 'http://store.steampowered.com/search/?developer=Oovee%20Simulation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Oovee Simulation');
INSERT INTO store_developers (name, website_url) SELECT 'Opus', 'http://store.steampowered.com/search/?developer=Opus%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Opus');
INSERT INTO store_developers (name, website_url) SELECT 'Other Ocean Interactive', 'http://store.steampowered.com/search/?developer=Other%20Ocean%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Other Ocean Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Out of the Park Developments', 'http://store.steampowered.com/search/?developer=Out%20of%20the%20Park%20Developments' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Out of the Park Developments');
INSERT INTO store_developers (name, website_url) SELECT 'Outerlight Ltd.', 'http://store.steampowered.com/search/?developer=Outerlight%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Outerlight Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Over the Top Games', 'http://store.steampowered.com/search/?developer=Over%20the%20Top%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Over the Top Games');
INSERT INTO store_developers (name, website_url) SELECT 'Overhaul Games', 'http://store.steampowered.com/search/?developer=Overhaul%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Overhaul Games');
INSERT INTO store_developers (name, website_url) SELECT 'OVERKILL - a Starbreeze Studio.', 'http://store.steampowered.com/search/?developer=OVERKILL%20-%20a%20Starbreeze%20Studio.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='OVERKILL - a Starbreeze Studio.');
INSERT INTO store_developers (name, website_url) SELECT 'OVERKILL Software', 'http://store.steampowered.com/search/?developer=OVERKILL%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='OVERKILL Software');
INSERT INTO store_developers (name, website_url) SELECT 'Owlchemy Labs', 'http://store.steampowered.com/search/?developer=Owlchemy%20Labs' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Owlchemy Labs');
INSERT INTO store_developers (name, website_url) SELECT 'Oxeye Game Studio', 'http://store.steampowered.com/search/?developer=Oxeye%20Game%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Oxeye Game Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Paleo Entertainment', 'http://store.steampowered.com/search/?developer=Paleo%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Paleo Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Pandemic Studios', 'http://store.steampowered.com/search/?developer=Pandemic%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pandemic Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Pantera Entertainment', 'http://store.steampowered.com/search/?developer=Pantera%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pantera Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Paradox', 'http://store.steampowered.com/search/?developer=Paradox' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Paradox');
INSERT INTO store_developers (name, website_url) SELECT 'Paradox Development Studio', 'http://store.steampowered.com/search/?developer=Paradox%20Development%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Paradox Development Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Paradox Interactive', 'http://store.steampowered.com/search/?developer=Paradox%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Paradox Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Paradox North', 'http://store.steampowered.com/search/?developer=Paradox%20North' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Paradox North');
INSERT INTO store_developers (name, website_url) SELECT 'Paragon Studios™', 'http://store.steampowered.com/search/?developer=Paragon%20Studios%E2%84%A2' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Paragon Studios™');
INSERT INTO store_developers (name, website_url) SELECT 'Parallax Arts Studio', 'http://store.steampowered.com/search/?developer=Parallax%20Arts%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Parallax Arts Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Pendulo Studios', 'http://store.steampowered.com/search/?developer=Pendulo%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pendulo Studios');
INSERT INTO store_developers (name, website_url) SELECT 'People Can Fly', 'http://store.steampowered.com/search/?developer=People%20Can%20Fly' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='People Can Fly');
INSERT INTO store_developers (name, website_url) SELECT 'Perfect World Beijing', 'http://store.steampowered.com/search/?developer=Perfect%20World%20Beijing' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Perfect World Beijing');
INSERT INTO store_developers (name, website_url) SELECT 'Perfect World Shanghai', 'http://store.steampowered.com/search/?developer=Perfect%20World%20Shanghai' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Perfect World Shanghai');
INSERT INTO store_developers (name, website_url) SELECT 'Perpetual FX Creative', 'http://store.steampowered.com/search/?developer=Perpetual%20FX%20Creative' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Perpetual FX Creative');
INSERT INTO store_developers (name, website_url) SELECT 'Peter Brinson and Kurosh ValaNejad', 'http://store.steampowered.com/search/?developer=Peter%20Brinson%20and%20Kurosh%20ValaNejad' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Peter Brinson and Kurosh ValaNejad');
INSERT INTO store_developers (name, website_url) SELECT 'Peter Gillam', 'http://store.steampowered.com/search/?developer=Peter%20Gillam' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Peter Gillam');
INSERT INTO store_developers (name, website_url) SELECT 'Petroglyph', 'http://store.steampowered.com/search/?developer=Petroglyph' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Petroglyph');
INSERT INTO store_developers (name, website_url) SELECT 'Petroglyph Games', 'http://store.steampowered.com/search/?developer=Petroglyph%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Petroglyph Games');
INSERT INTO store_developers (name, website_url) SELECT 'Phenomic', 'http://store.steampowered.com/search/?developer=Phenomic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Phenomic');
INSERT INTO store_developers (name, website_url) SELECT 'Phobic Studios', 'http://store.steampowered.com/search/?developer=Phobic%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Phobic Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Phoenix Online Studios', 'http://store.steampowered.com/search/?developer=Phoenix%20Online%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Phoenix Online Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Phosphor Games', 'http://store.steampowered.com/search/?developer=Phosphor%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Phosphor Games');
INSERT INTO store_developers (name, website_url) SELECT 'Phr00t''s Software', 'http://store.steampowered.com/search/?developer=Phr00t%27s%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Phr00t''s Software');
INSERT INTO store_developers (name, website_url) SELECT 'Pieces Interactive', 'http://store.steampowered.com/search/?developer=Pieces%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pieces Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Pilgway', 'http://store.steampowered.com/search/?developer=Pilgway' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pilgway');
INSERT INTO store_developers (name, website_url) SELECT 'PipeStudio', 'http://store.steampowered.com/search/?developer=PipeStudio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PipeStudio');
INSERT INTO store_developers (name, website_url) SELECT 'Piranha Bytes', 'http://store.steampowered.com/search/?developer=Piranha%20Bytes' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Piranha Bytes');
INSERT INTO store_developers (name, website_url) SELECT 'Piranha – Bytes', 'http://store.steampowered.com/search/?developer=Piranha%20%E2%80%93%20Bytes%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Piranha – Bytes');
INSERT INTO store_developers (name, website_url) SELECT 'Pirates, Vikings and Knights II Team', 'http://store.steampowered.com/search/?developer=Pirates%2C%20Vikings%20and%20Knights%20II%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pirates, Vikings and Knights II Team');
INSERT INTO store_developers (name, website_url) SELECT 'Pivotal Games', 'http://store.steampowered.com/search/?developer=Pivotal%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pivotal Games');
INSERT INTO store_developers (name, website_url) SELECT 'Pixel Revolution', 'http://store.steampowered.com/search/?developer=Pixel%20Revolution' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pixel Revolution');
INSERT INTO store_developers (name, website_url) SELECT 'Pixelante Game Studios', 'http://store.steampowered.com/search/?developer=Pixelante%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pixelante Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Plan of Attack Team', 'http://store.steampowered.com/search/?developer=Plan%20of%20Attack%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Plan of Attack Team');
INSERT INTO store_developers (name, website_url) SELECT 'Planet Moon Studios', 'http://store.steampowered.com/search/?developer=Planet%20Moon%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Planet Moon Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Plastic Piranha', 'http://store.steampowered.com/search/?developer=Plastic%20Piranha' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Plastic Piranha');
INSERT INTO store_developers (name, website_url) SELECT 'Platine Dispositif', 'http://store.steampowered.com/search/?developer=Platine%20Dispositif' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Platine Dispositif');
INSERT INTO store_developers (name, website_url) SELECT 'PLAY', 'http://store.steampowered.com/search/?developer=PLAY' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PLAY');
INSERT INTO store_developers (name, website_url) SELECT 'Playbrains', 'http://store.steampowered.com/search/?developer=Playbrains' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Playbrains');
INSERT INTO store_developers (name, website_url) SELECT 'Playdead', 'http://store.steampowered.com/search/?developer=Playdead' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Playdead');
INSERT INTO store_developers (name, website_url) SELECT 'PlayFirst', 'http://store.steampowered.com/search/?developer=PlayFirst' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PlayFirst');
INSERT INTO store_developers (name, website_url) SELECT 'Playrix Entertainment', 'http://store.steampowered.com/search/?developer=Playrix%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Playrix Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Playstos Entertainment', 'http://store.steampowered.com/search/?developer=Playstos%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Playstos Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'PlayWay S.A.', 'http://store.steampowered.com/search/?developer=PlayWay%20S.A.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PlayWay S.A.');
INSERT INTO store_developers (name, website_url) SELECT 'Pocketwatch Games', 'http://store.steampowered.com/search/?developer=Pocketwatch%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pocketwatch Games');
INSERT INTO store_developers (name, website_url) SELECT 'Point Five Projects', 'http://store.steampowered.com/search/?developer=Point%20Five%20Projects' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Point Five Projects');
INSERT INTO store_developers (name, website_url) SELECT 'PolyPusher Studios', 'http://store.steampowered.com/search/?developer=PolyPusher%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PolyPusher Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Polytron Corporation', 'http://store.steampowered.com/search/?developer=Polytron%20Corporation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Polytron Corporation');
INSERT INTO store_developers (name, website_url) SELECT 'PomPom', 'http://store.steampowered.com/search/?developer=PomPom' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PomPom');
INSERT INTO store_developers (name, website_url) SELECT 'PomPom Games', 'http://store.steampowered.com/search/?developer=PomPom%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PomPom Games');
INSERT INTO store_developers (name, website_url) SELECT 'PopCap Games', 'http://store.steampowered.com/search/?developer=PopCap%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PopCap Games');
INSERT INTO store_developers (name, website_url) SELECT 'PopCap Games, Inc.', 'http://store.steampowered.com/search/?developer=PopCap%20Games%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PopCap Games, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Poppermost Productions', 'http://store.steampowered.com/search/?developer=Poppermost%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Poppermost Productions');
INSERT INTO store_developers (name, website_url) SELECT 'PopTop', 'http://store.steampowered.com/search/?developer=PopTop' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PopTop');
INSERT INTO store_developers (name, website_url) SELECT 'PopTop Software', 'http://store.steampowered.com/search/?developer=PopTop%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PopTop Software');
INSERT INTO store_developers (name, website_url) SELECT 'Positech Games', 'http://store.steampowered.com/search/?developer=Positech%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Positech Games');
INSERT INTO store_developers (name, website_url) SELECT 'Power of 2', 'http://store.steampowered.com/search/?developer=Power%20of%202' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Power of 2');
INSERT INTO store_developers (name, website_url) SELECT 'Press Play', 'http://store.steampowered.com/search/?developer=Press%20Play' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Press Play');
INSERT INTO store_developers (name, website_url) SELECT 'Prima Games', 'http://store.steampowered.com/search/?developer=Prima%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Prima Games');
INSERT INTO store_developers (name, website_url) SELECT 'ProjectorGames', 'http://store.steampowered.com/search/?developer=ProjectorGames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ProjectorGames');
INSERT INTO store_developers (name, website_url) SELECT 'Promotion Software', 'http://store.steampowered.com/search/?developer=Promotion%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Promotion Software');
INSERT INTO store_developers (name, website_url) SELECT 'Proper Games', 'http://store.steampowered.com/search/?developer=Proper%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Proper Games');
INSERT INTO store_developers (name, website_url) SELECT 'Provox Games', 'http://store.steampowered.com/search/?developer=Provox%20Games%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Provox Games');
INSERT INTO store_developers (name, website_url) SELECT 'Psyonix', 'http://store.steampowered.com/search/?developer=Psyonix' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Psyonix');
INSERT INTO store_developers (name, website_url) SELECT 'Punchers Impact', 'http://store.steampowered.com/search/?developer=Punchers%20Impact' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Punchers Impact');
INSERT INTO store_developers (name, website_url) SELECT 'Puny Human Games', 'http://store.steampowered.com/search/?developer=Puny%20Human%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Puny Human Games');
INSERT INTO store_developers (name, website_url) SELECT 'Puppygames', 'http://store.steampowered.com/search/?developer=Puppygames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Puppygames');
INSERT INTO store_developers (name, website_url) SELECT 'PV Games', 'http://store.steampowered.com/search/?developer=PV%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PV Games');
INSERT INTO store_developers (name, website_url) SELECT 'PVKII Team', 'http://store.steampowered.com/search/?developer=PVKII%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='PVKII Team');
INSERT INTO store_developers (name, website_url) SELECT 'Pwnee Studios', 'http://store.steampowered.com/search/?developer=Pwnee%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pwnee Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Pyro Studios', 'http://store.steampowered.com/search/?developer=Pyro%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Pyro Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Q Entertainment Inc.', 'http://store.steampowered.com/search/?developer=Q%20Entertainment%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Q Entertainment Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Q-Games, Ltd.', 'http://store.steampowered.com/search/?developer=Q-Games%2C%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Q-Games, Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'QCF Design', 'http://store.steampowered.com/search/?developer=QCF%20Design' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='QCF Design');
INSERT INTO store_developers (name, website_url) SELECT 'Qooc Software', 'http://store.steampowered.com/search/?developer=Qooc%20Software%20' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Qooc Software');
INSERT INTO store_developers (name, website_url) SELECT 'Quadriga', 'http://store.steampowered.com/search/?developer=Quadriga' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Quadriga');
INSERT INTO store_developers (name, website_url) SELECT 'Quadriga Games', 'http://store.steampowered.com/search/?developer=Quadriga%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Quadriga Games');
INSERT INTO store_developers (name, website_url) SELECT 'Quantic Dream', 'http://store.steampowered.com/search/?developer=Quantic%20Dream' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Quantic Dream');
INSERT INTO store_developers (name, website_url) SELECT 'Queasy Games', 'http://store.steampowered.com/search/?developer=Queasy%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Queasy Games');
INSERT INTO store_developers (name, website_url) SELECT 'R C Knight', 'http://store.steampowered.com/search/?developer=R%20C%20Knight' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='R C Knight');
INSERT INTO store_developers (name, website_url) SELECT 'Radial Games Corp', 'http://store.steampowered.com/search/?developer=Radial%20Games%20Corp' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Radial Games Corp');
INSERT INTO store_developers (name, website_url) SELECT 'Radical Entertainment', 'http://store.steampowered.com/search/?developer=Radical%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Radical Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Radioactive Software', 'http://store.steampowered.com/search/?developer=Radioactive%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Radioactive Software');
INSERT INTO store_developers (name, website_url) SELECT 'Radon Labs', 'http://store.steampowered.com/search/?developer=Headup%20Games%20%2F%20Radon%20Labs' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Radon Labs');
INSERT INTO store_developers (name, website_url) SELECT 'Ragequit Corporation', 'http://store.steampowered.com/search/?developer=Ragequit%20Corporation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ragequit Corporation');
INSERT INTO store_developers (name, website_url) SELECT 'Ragtag Studio', 'http://store.steampowered.com/search/?developer=Ragtag%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ragtag Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Rail Simulator.com', 'http://store.steampowered.com/search/?developer=Rail%20Simulator.com' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rail Simulator.com');
INSERT INTO store_developers (name, website_url) SELECT 'RailSimulator.com', 'http://store.steampowered.com/search/?developer=RailSimulator.com' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='RailSimulator.com');
INSERT INTO store_developers (name, website_url) SELECT 'Rain Games', 'http://store.steampowered.com/search/?developer=Rain%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rain Games');
INSERT INTO store_developers (name, website_url) SELECT 'Rainbow', 'http://store.steampowered.com/search/?developer=Rainbow' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rainbow');
INSERT INTO store_developers (name, website_url) SELECT 'Rake In Grass', 'http://store.steampowered.com/search/?developer=Rake%20In%20Grass' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rake In Grass');
INSERT INTO store_developers (name, website_url) SELECT 'Ratloop Asia', 'http://store.steampowered.com/search/?developer=Ratloop%20Asia' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ratloop Asia');
INSERT INTO store_developers (name, website_url) SELECT 'Raven Software', 'http://store.steampowered.com/search/?developer=Raven%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Raven Software');
INSERT INTO store_developers (name, website_url) SELECT 'RavenSoft / id Software', 'http://store.steampowered.com/search/?developer=RavenSoft%20%2F%20id%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='RavenSoft / id Software');
INSERT INTO store_developers (name, website_url) SELECT 'Razer', 'http://store.steampowered.com/search/?developer=Razer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Razer');
INSERT INTO store_developers (name, website_url) SELECT 'RC Knight', 'http://store.steampowered.com/search/?developer=RC%20Knight' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='RC Knight');
INSERT INTO store_developers (name, website_url) SELECT 'Re-Logic', 'http://store.steampowered.com/search/?developer=Re-Logic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Re-Logic');
INSERT INTO store_developers (name, website_url) SELECT 'React Games', 'http://store.steampowered.com/search/?developer=React%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='React Games');
INSERT INTO store_developers (name, website_url) SELECT 'Reality Pump', 'http://store.steampowered.com/search/?developer=Reality%20Pump' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Reality Pump');
INSERT INTO store_developers (name, website_url) SELECT 'Reality Pump Studios', 'http://store.steampowered.com/search/?developer=Reality%20Pump%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Reality Pump Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Realmforge Studios', 'http://store.steampowered.com/search/?developer=Realmforge%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Realmforge Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Realtime Worlds', 'http://store.steampowered.com/search/?developer=Realtime%20Worlds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Realtime Worlds');
INSERT INTO store_developers (name, website_url) SELECT 'Rebellion', 'http://store.steampowered.com/search/?developer=Rebellion' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rebellion');
INSERT INTO store_developers (name, website_url) SELECT 'Recoil Games', 'http://store.steampowered.com/search/?developer=Recoil%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Recoil Games');
INSERT INTO store_developers (name, website_url) SELECT 'Red Barrels', 'http://store.steampowered.com/search/?developer=Red%20Barrels' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Red Barrels');
INSERT INTO store_developers (name, website_url) SELECT 'Red Chain', 'http://store.steampowered.com/search/?developer=Red%20Chain' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Red Chain');
INSERT INTO store_developers (name, website_url) SELECT 'Red Dot Games', 'http://store.steampowered.com/search/?developer=Red%20Dot%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Red Dot Games');
INSERT INTO store_developers (name, website_url) SELECT 'RED DUCK Inc.', 'http://store.steampowered.com/search/?developer=RED%20DUCK%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='RED DUCK Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Red Redemption', 'http://store.steampowered.com/search/?developer=Red%20Redemption' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Red Redemption');
INSERT INTO store_developers (name, website_url) SELECT 'Red Rocket Games', 'http://store.steampowered.com/search/?developer=Red%20Rocket%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Red Rocket Games');
INSERT INTO store_developers (name, website_url) SELECT 'Red Storm Entertainment', 'http://store.steampowered.com/search/?developer=Red%20Storm%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Red Storm Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Redlynx', 'http://store.steampowered.com/search/?developer=Redlynx' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Redlynx');
INSERT INTO store_developers (name, website_url) SELECT 'Redlynx Ltd', 'http://store.steampowered.com/search/?developer=Redlynx%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Redlynx Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Reflexive Entertainment', 'http://store.steampowered.com/search/?developer=Reflexive%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Reflexive Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Regolith Games', 'http://store.steampowered.com/search/?developer=Regolith%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Regolith Games');
INSERT INTO store_developers (name, website_url) SELECT 'Related', 'http://store.steampowered.com/search/?developer=Related' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Related');
INSERT INTO store_developers (name, website_url) SELECT 'Related Designs', 'http://store.steampowered.com/search/?developer=Related%20Designs' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Related Designs');
INSERT INTO store_developers (name, website_url) SELECT 'Relentless Software', 'http://store.steampowered.com/search/?developer=Relentless%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Relentless Software');
INSERT INTO store_developers (name, website_url) SELECT 'Relic', 'http://store.steampowered.com/search/?developer=Relic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Relic');
INSERT INTO store_developers (name, website_url) SELECT 'Relic Entertainment', 'http://store.steampowered.com/search/?developer=Relic%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Relic Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Reloaded Productions', 'http://store.steampowered.com/search/?developer=Reloaded%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Reloaded Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Remar Games', 'http://store.steampowered.com/search/?developer=Remar%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Remar Games');
INSERT INTO store_developers (name, website_url) SELECT 'Remedy Entertainment', 'http://store.steampowered.com/search/?developer=Remedy%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Remedy Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Remedy Entertainment Ltd.', 'http://store.steampowered.com/search/?developer=Remedy%20Entertainment%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Remedy Entertainment Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Remode', 'http://store.steampowered.com/search/?developer=Remode' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Remode');
INSERT INTO store_developers (name, website_url) SELECT 'Renegade Kid', 'http://store.steampowered.com/search/?developer=Renegade%20Kid' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Renegade Kid');
INSERT INTO store_developers (name, website_url) SELECT 'Replay Studios', 'http://store.steampowered.com/search/?developer=Replay%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Replay Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Reptile Games', 'http://store.steampowered.com/search/?developer=Reptile%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Reptile Games');
INSERT INTO store_developers (name, website_url) SELECT 'Retro Affect', 'http://store.steampowered.com/search/?developer=Retro%20Affect' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Retro Affect');
INSERT INTO store_developers (name, website_url) SELECT 'Retro Affect & WiL Whitlark', 'http://store.steampowered.com/search/?developer=Retro%20Affect%20%26%20WiL%20Whitlark' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Retro Affect & WiL Whitlark');
INSERT INTO store_developers (name, website_url) SELECT 'Retro64, Inc.', 'http://store.steampowered.com/search/?developer=Retro64%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Retro64, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Reverie World Studios', 'http://store.steampowered.com/search/?developer=Reverie%20World%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Reverie World Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Revolution Software Ltd', 'http://store.steampowered.com/search/?developer=Revolution%20Software%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Revolution Software Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Rich Vreeland (Disasterpeace)', 'http://store.steampowered.com/search/?developer=Rich%20Vreeland%20%28Disasterpeace%29' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rich Vreeland (Disasterpeace)');
INSERT INTO store_developers (name, website_url) SELECT 'Richard Hofmeier', 'http://store.steampowered.com/search/?developer=Richard%20Hofmeier' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Richard Hofmeier');
INSERT INTO store_developers (name, website_url) SELECT 'Richard Perrin', 'http://store.steampowered.com/search/?developer=Richard%20Perrin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Richard Perrin');
INSERT INTO store_developers (name, website_url) SELECT 'RichMakeGame', 'http://store.steampowered.com/search/?developer=RichMakeGame' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='RichMakeGame');
INSERT INTO store_developers (name, website_url) SELECT 'Riot Act Team', 'http://store.steampowered.com/search/?developer=Riot%20Act%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Riot Act Team');
INSERT INTO store_developers (name, website_url) SELECT 'Riot Games', 'http://store.steampowered.com/search/?developer=Riot%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Riot Games');
INSERT INTO store_developers (name, website_url) SELECT 'Rising Star Games', 'http://store.steampowered.com/search/?developer=Rising%20Star%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rising Star Games');
INSERT INTO store_developers (name, website_url) SELECT 'Rising Storm Team', 'http://store.steampowered.com/search/?developer=Rising%20Storm%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rising Storm Team');
INSERT INTO store_developers (name, website_url) SELECT 'Ritual Entertainment', 'http://store.steampowered.com/search/?developer=Ritual%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ritual Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Robomodo', 'http://store.steampowered.com/search/?developer=Robomodo' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Robomodo');
INSERT INTO store_developers (name, website_url) SELECT 'Robot Entertainment', 'http://store.steampowered.com/search/?developer=Robot%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Robot Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Robotronic Games', 'http://store.steampowered.com/search/?developer=Robotronic%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Robotronic Games');
INSERT INTO store_developers (name, website_url) SELECT 'Rock 24 Team', 'http://store.steampowered.com/search/?developer=Rock%2024%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rock 24 Team');
INSERT INTO store_developers (name, website_url) SELECT 'Rocket Bear Games', 'http://store.steampowered.com/search/?developer=Rocket%20Bear%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rocket Bear Games');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar Games', 'http://store.steampowered.com/search/?developer=Rockstar%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar Games');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar Leeds', 'http://store.steampowered.com/search/?developer=Rockstar%20Leeds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar Leeds');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar New England', 'http://store.steampowered.com/search/?developer=Rockstar%20New%20England' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar New England');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar North', 'http://store.steampowered.com/search/?developer=Rockstar%20North' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar North');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar North / Toronto', 'http://store.steampowered.com/search/?developer=Rockstar%20North%20%2F%20Toronto' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar North / Toronto');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar San Diego', 'http://store.steampowered.com/search/?developer=Rockstar%20San%20Diego' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar San Diego');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar Studios', 'http://store.steampowered.com/search/?developer=Rockstar%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Rockstar Toronto', 'http://store.steampowered.com/search/?developer=Rockstar%20Toronto' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rockstar Toronto');
INSERT INTO store_developers (name, website_url) SELECT 'Rocksteady Studios', 'http://store.steampowered.com/search/?developer=Rocksteady%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rocksteady Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Rogue Entertainment', 'http://store.steampowered.com/search/?developer=Rogue%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rogue Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Roman Syrovatka', 'http://store.steampowered.com/search/?developer=Roman%20Syrovatka' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Roman Syrovatka');
INSERT INTO store_developers (name, website_url) SELECT 'Ronimo Games', 'http://store.steampowered.com/search/?developer=Ronimo%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ronimo Games');
INSERT INTO store_developers (name, website_url) SELECT 'ROSSO INDEX K.K.', 'http://store.steampowered.com/search/?developer=ROSSO%20INDEX%20K.K.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ROSSO INDEX K.K.');
INSERT INTO store_developers (name, website_url) SELECT 'Rovio Entertainment Ltd', 'http://store.steampowered.com/search/?developer=Rovio%20Entertainment%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rovio Entertainment Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'RTL interactive', 'http://store.steampowered.com/search/?developer=RTL%20interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='RTL interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Rubicon Development', 'http://store.steampowered.com/search/?developer=Rubicon%20Development' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rubicon Development');
INSERT INTO store_developers (name, website_url) SELECT 'Rudolf Kremers & Alex May', 'http://store.steampowered.com/search/?developer=Rudolf%20Kremers%20%26%20Alex%20May' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rudolf Kremers & Alex May');
INSERT INTO store_developers (name, website_url) SELECT 'Rune Forge', 'http://store.steampowered.com/search/?developer=Rune%20Forge' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Rune Forge');
INSERT INTO store_developers (name, website_url) SELECT 'RuneStorm', 'http://store.steampowered.com/search/?developer=RuneStorm' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='RuneStorm');
INSERT INTO store_developers (name, website_url) SELECT 'Runewaker', 'http://store.steampowered.com/search/?developer=Runewaker' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Runewaker');
INSERT INTO store_developers (name, website_url) SELECT 'Runic Games', 'http://store.steampowered.com/search/?developer=Runic%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Runic Games');
INSERT INTO store_developers (name, website_url) SELECT 'Running With Scissors', 'http://store.steampowered.com/search/?developer=Running%20With%20Scissors' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Running With Scissors');
INSERT INTO store_developers (name, website_url) SELECT 'S2 Games, LLC', 'http://store.steampowered.com/search/?developer=S2%20Games%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='S2 Games, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Saber Interactive', 'http://store.steampowered.com/search/?developer=Saber%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Saber Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Sabi Games', 'http://store.steampowered.com/search/?developer=Sabi%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sabi Games');
INSERT INTO store_developers (name, website_url) SELECT 'Saibot Studios', 'http://store.steampowered.com/search/?developer=Saibot%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Saibot Studios');
INSERT INTO store_developers (name, website_url) SELECT 'SaintXi', 'http://store.steampowered.com/search/?developer=SaintXi' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SaintXi');
INSERT INTO store_developers (name, website_url) SELECT 'Sakari Indie', 'http://store.steampowered.com/search/?developer=Sakari%20Indie' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sakari Indie');
INSERT INTO store_developers (name, website_url) SELECT 'Sakari Indie & GriN', 'http://store.steampowered.com/search/?developer=Sakari%20Indie%20%26%20GriN' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sakari Indie & GriN');
INSERT INTO store_developers (name, website_url) SELECT 'Sandlot Games', 'http://store.steampowered.com/search/?developer=Sandlot%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sandlot Games');
INSERT INTO store_developers (name, website_url) SELECT 'Sandstorm Productions', 'http://store.steampowered.com/search/?developer=Sandstorm%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sandstorm Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Sandswept Studios', 'http://store.steampowered.com/search/?developer=Sandswept%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sandswept Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Santa Ragione', 'http://store.steampowered.com/search/?developer=Santa%20Ragione' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Santa Ragione');
INSERT INTO store_developers (name, website_url) SELECT 'Sanzaru Games', 'http://store.steampowered.com/search/?developer=Sanzaru%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sanzaru Games');
INSERT INTO store_developers (name, website_url) SELECT 'Sarbakan', 'http://store.steampowered.com/search/?developer=Sarbakan' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sarbakan');
INSERT INTO store_developers (name, website_url) SELECT 'Sauropod Studio', 'http://store.steampowered.com/search/?developer=Sauropod%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sauropod Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Science and Industry Team', 'http://store.steampowered.com/search/?developer=Science%20and%20Industry%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Science and Industry Team');
INSERT INTO store_developers (name, website_url) SELECT 'Scientifically Proven', 'http://store.steampowered.com/search/?developer=Scientifically%20Proven' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Scientifically Proven');
INSERT INTO store_developers (name, website_url) SELECT 'Scirra', 'http://store.steampowered.com/search/?developer=Scirra' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Scirra');
INSERT INTO store_developers (name, website_url) SELECT 'Screwfly', 'http://store.steampowered.com/search/?developer=Screwfly' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Screwfly');
INSERT INTO store_developers (name, website_url) SELECT 'SCS Software', 'http://store.steampowered.com/search/?developer=SCS%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SCS Software');
INSERT INTO store_developers (name, website_url) SELECT 'Seamless Entertainment', 'http://store.steampowered.com/search/?developer=Seamless%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Seamless Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Sean Hogan and Jonathan Kittaka', 'http://store.steampowered.com/search/?developer=Sean%20Hogan%20and%20Jonathan%20Kittaka' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sean Hogan and Jonathan Kittaka');
INSERT INTO store_developers (name, website_url) SELECT 'Secret Base', 'http://store.steampowered.com/search/?developer=Secret%20Base' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Secret Base');
INSERT INTO store_developers (name, website_url) SELECT 'Secret Exit Ltd.', 'http://store.steampowered.com/search/?developer=Secret%20Exit%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Secret Exit Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Seed Studio', 'http://store.steampowered.com/search/?developer=Seed%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Seed Studio');
INSERT INTO store_developers (name, website_url) SELECT 'SeeThrough Studios', 'http://store.steampowered.com/search/?developer=SeeThrough%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SeeThrough Studios');
INSERT INTO store_developers (name, website_url) SELECT 'SEGA', 'http://store.steampowered.com/search/?developer=SEGA' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SEGA');
INSERT INTO store_developers (name, website_url) SELECT 'Sega Racing Studio', 'http://store.steampowered.com/search/?developer=Sega%20Racing%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sega Racing Studio');
INSERT INTO store_developers (name, website_url) SELECT 'SEGA Studios Australia', 'http://store.steampowered.com/search/?developer=SEGA%20Studios%20Australia' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SEGA Studios Australia');
INSERT INTO store_developers (name, website_url) SELECT 'Serellan LLC', 'http://store.steampowered.com/search/?developer=Serellan%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Serellan LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Serious Brew', 'http://store.steampowered.com/search/?developer=Serious%20Brew' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Serious Brew');
INSERT INTO store_developers (name, website_url) SELECT 'Serious Brothers', 'http://store.steampowered.com/search/?developer=Serious%20Brothers' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Serious Brothers');
INSERT INTO store_developers (name, website_url) SELECT 'Shadow Planet Productions', 'http://store.steampowered.com/search/?developer=Shadow%20Planet%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Shadow Planet Productions');
INSERT INTO store_developers (name, website_url) SELECT 'ShadowShifters', 'http://store.steampowered.com/search/?developer=ShadowShifters' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ShadowShifters');
INSERT INTO store_developers (name, website_url) SELECT 'Shiny Entertainment', 'http://store.steampowered.com/search/?developer=Shiny%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Shiny Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Shiro Games', 'http://store.steampowered.com/search/?developer=Shiro%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Shiro Games');
INSERT INTO store_developers (name, website_url) SELECT 'Shiver Games', 'http://store.steampowered.com/search/?developer=Shiver%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Shiver Games');
INSERT INTO store_developers (name, website_url) SELECT 'Shorebound Studios', 'http://store.steampowered.com/search/?developer=Shorebound%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Shorebound Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Shovsoft', 'http://store.steampowered.com/search/?developer=Shovsoft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Shovsoft');
INSERT INTO store_developers (name, website_url) SELECT 'SI Games', 'http://store.steampowered.com/search/?developer=SI%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SI Games');
INSERT INTO store_developers (name, website_url) SELECT 'Sick Puppies', 'http://store.steampowered.com/search/?developer=Sick%20Puppies' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sick Puppies');
INSERT INTO store_developers (name, website_url) SELECT 'Sidhe', 'http://store.steampowered.com/search/?developer=Sidhe' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sidhe');
INSERT INTO store_developers (name, website_url) SELECT 'Sidhe Interactive', 'http://store.steampowered.com/search/?developer=Sidhe%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sidhe Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Sigma Team Inc.', 'http://store.steampowered.com/search/?developer=Sigma%20Team%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sigma Team Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Signal Studios', 'http://store.steampowered.com/search/?developer=Signal%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Signal Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Silent Dreams', 'http://store.steampowered.com/search/?developer=Silent%20Dreams' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Silent Dreams');
INSERT INTO store_developers (name, website_url) SELECT 'Silver Wish Games', 'http://store.steampowered.com/search/?developer=Silver%20Wish%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Silver Wish Games');
INSERT INTO store_developers (name, website_url) SELECT 'Silverball Studios', 'http://store.steampowered.com/search/?developer=Silverball%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Silverball Studios');
INSERT INTO store_developers (name, website_url) SELECT 'SilverSphereStudios', 'http://store.steampowered.com/search/?developer=SilverSphereStudios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SilverSphereStudios');
INSERT INTO store_developers (name, website_url) SELECT 'SimBin', 'http://store.steampowered.com/search/?developer=SimBin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SimBin');
INSERT INTO store_developers (name, website_url) SELECT 'SimBin Studios AB', 'http://store.steampowered.com/search/?developer=SimBin%20Studios%20AB' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SimBin Studios AB');
INSERT INTO store_developers (name, website_url) SELECT 'Simon Roth', 'http://store.steampowered.com/search/?developer=Simon%20Roth' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Simon Roth');
INSERT INTO store_developers (name, website_url) SELECT 'Sixense Studios', 'http://store.steampowered.com/search/?developer=Sixense%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sixense Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Size Five Games', 'http://store.steampowered.com/search/?developer=Size%20Five%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Size Five Games');
INSERT INTO store_developers (name, website_url) SELECT 'SkeinGlobe', 'http://store.steampowered.com/search/?developer=SkeinGlobe' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SkeinGlobe');
INSERT INTO store_developers (name, website_url) SELECT 'Sky Fallen', 'http://store.steampowered.com/search/?developer=Sky%20Fallen' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sky Fallen');
INSERT INTO store_developers (name, website_url) SELECT 'Skybox', 'http://store.steampowered.com/search/?developer=Skybox' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Skybox');
INSERT INTO store_developers (name, website_url) SELECT 'SkyFallen Entertainment', 'http://store.steampowered.com/search/?developer=SkyFallen%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SkyFallen Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'SkyGoblin', 'http://store.steampowered.com/search/?developer=SkyGoblin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SkyGoblin');
INSERT INTO store_developers (name, website_url) SELECT 'SkyRiver Studios', 'http://store.steampowered.com/search/?developer=SkyRiver%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SkyRiver Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Slam', 'http://store.steampowered.com/search/?developer=Slam' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Slam');
INSERT INTO store_developers (name, website_url) SELECT 'Slam Dunk Studios', 'http://store.steampowered.com/search/?developer=Slam%20Dunk%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Slam Dunk Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Slant Six Games', 'http://store.steampowered.com/search/?developer=Slant%20Six%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Slant Six Games');
INSERT INTO store_developers (name, website_url) SELECT 'Sledgehammer', 'http://store.steampowered.com/search/?developer=Sledgehammer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sledgehammer');
INSERT INTO store_developers (name, website_url) SELECT 'Sledgehammer Games', 'https://store.steampowered.com/search/?developer=Sledgehammer%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sledgehammer Games');
INSERT INTO store_developers (name, website_url) SELECT 'Slightly Mad Studios', 'http://store.steampowered.com/search/?developer=Slightly%20Mad%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Slightly Mad Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Smashball Labs LLC', 'http://store.steampowered.com/search/?developer=Smashball%20Labs%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Smashball Labs LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Smestorp Limited', 'http://store.steampowered.com/search/?developer=Smestorp%20Limited' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Smestorp Limited');
INSERT INTO store_developers (name, website_url) SELECT 'SmokeBox', 'http://store.steampowered.com/search/?developer=SmokeBox' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SmokeBox');
INSERT INTO store_developers (name, website_url) SELECT 'Smudged Cat Games Ltd', 'http://store.steampowered.com/search/?developer=Smudged%20Cat%20Games%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Smudged Cat Games Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'SNK Games', 'http://store.steampowered.com/search/?developer=SNK%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SNK Games');
INSERT INTO store_developers (name, website_url) SELECT 'SNK Playmore', 'http://store.steampowered.com/search/?developer=SNK%20Playmore' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SNK Playmore');
INSERT INTO store_developers (name, website_url) SELECT 'Snowbird Games', 'http://store.steampowered.com/search/?developer=Snowbird%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Snowbird Games');
INSERT INTO store_developers (name, website_url) SELECT 'Snowblind Studios', 'http://store.steampowered.com/search/?developer=Snowblind%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Snowblind Studios');
INSERT INTO store_developers (name, website_url) SELECT 'SoftLab-NSK', 'http://store.steampowered.com/search/?developer=SoftLab-NSK' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SoftLab-NSK');
INSERT INTO store_developers (name, website_url) SELECT 'Soldak Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Soldak%20Entertainment%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Soldak Entertainment, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Sonalysts', 'http://store.steampowered.com/search/?developer=Sonalysts' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sonalysts');
INSERT INTO store_developers (name, website_url) SELECT 'Songquito UG', 'http://store.steampowered.com/search/?developer=Songquito%20UG' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Songquito UG');
INSERT INTO store_developers (name, website_url) SELECT 'Sonic Boom Games', 'http://store.steampowered.com/search/?developer=Sonic%20Boom%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sonic Boom Games');
INSERT INTO store_developers (name, website_url) SELECT 'Sony Online Entertainment', 'http://store.steampowered.com/search/?developer=Sony%20Online%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sony Online Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Sony Online Entertainment, LLC.', 'http://store.steampowered.com/search/?developer=Sony%20Online%20Entertainment%2C%20LLC.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sony Online Entertainment, LLC.');
INSERT INTO store_developers (name, website_url) SELECT 'Sos', 'http://store.steampowered.com/search/?developer=Sos' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sos');
INSERT INTO store_developers (name, website_url) SELECT 'Soulid Studio', 'http://store.steampowered.com/search/?developer=Soulid%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Soulid Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Source Forts Team', 'http://store.steampowered.com/search/?developer=Source%20Forts%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Source Forts Team');
INSERT INTO store_developers (name, website_url) SELECT 'Source Studio Ltd.', 'http://store.steampowered.com/search/?developer=Source%20Studio%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Source Studio Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Southend', 'http://store.steampowered.com/search/?developer=Southend' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Southend');
INSERT INTO store_developers (name, website_url) SELECT 'Space Budgie', 'http://store.steampowered.com/search/?developer=Space%20Budgie' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Space Budgie');
INSERT INTO store_developers (name, website_url) SELECT 'Spaces of Play', 'http://store.steampowered.com/search/?developer=Spaces%20of%20Play' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spaces of Play');
INSERT INTO store_developers (name, website_url) SELECT 'Spark Unlimited', 'http://store.steampowered.com/search/?developer=Spark%20Unlimited' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spark Unlimited');
INSERT INTO store_developers (name, website_url) SELECT 'sparsevector', 'http://store.steampowered.com/search/?developer=sparsevector' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='sparsevector');
INSERT INTO store_developers (name, website_url) SELECT 'Spearhead Games', 'http://store.steampowered.com/search/?developer=Spearhead%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spearhead Games');
INSERT INTO store_developers (name, website_url) SELECT 'Spectral Games', 'http://store.steampowered.com/search/?developer=Spectral%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spectral Games');
INSERT INTO store_developers (name, website_url) SELECT 'Spellbound', 'http://store.steampowered.com/search/?developer=Spellbound' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spellbound');
INSERT INTO store_developers (name, website_url) SELECT 'Spellbound Studios', 'http://store.steampowered.com/search/?developer=Spellbound%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spellbound Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Sperasoft, Inc.', 'http://store.steampowered.com/search/?developer=Sperasoft%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sperasoft, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Spicy Horse', 'http://store.steampowered.com/search/?developer=Spicy%20Horse' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spicy Horse');
INSERT INTO store_developers (name, website_url) SELECT 'Spicy Horse Games', 'http://store.steampowered.com/search/?developer=Spicy%20Horse%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spicy Horse Games');
INSERT INTO store_developers (name, website_url) SELECT 'Spidermonk Entertainment', 'http://store.steampowered.com/search/?developer=Spidermonk%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spidermonk Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Spiders', 'http://store.steampowered.com/search/?developer=Spiders' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spiders');
INSERT INTO store_developers (name, website_url) SELECT 'Spiderweb Software', 'http://store.steampowered.com/search/?developer=Spiderweb%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spiderweb Software');
INSERT INTO store_developers (name, website_url) SELECT 'Spike TV', 'http://store.steampowered.com/search/?developer=Spike%20TV' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spike TV');
INSERT INTO store_developers (name, website_url) SELECT 'SpikySnail', 'http://store.steampowered.com/search/?developer=SpikySnail' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SpikySnail');
INSERT INTO store_developers (name, website_url) SELECT 'SpinTop Games', 'http://store.steampowered.com/search/?developer=SpinTop%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SpinTop Games');
INSERT INTO store_developers (name, website_url) SELECT 'Spiral Game Studios', 'http://store.steampowered.com/search/?developer=Spiral%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spiral Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Spiral House', 'http://store.steampowered.com/search/?developer=Spiral%20House' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spiral House');
INSERT INTO store_developers (name, website_url) SELECT 'Splash Damage', 'http://store.steampowered.com/search/?developer=Splash%20Damage' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Splash Damage');
INSERT INTO store_developers (name, website_url) SELECT 'SPLine', 'http://store.steampowered.com/search/?developer=SPLine' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SPLine');
INSERT INTO store_developers (name, website_url) SELECT 'Spooky Squid Games Inc.', 'http://store.steampowered.com/search/?developer=Spooky%20Squid%20Games%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spooky Squid Games Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Sports Interactive', 'http://store.steampowered.com/search/?developer=Sports%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sports Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Sports Mogul', 'http://store.steampowered.com/search/?developer=Sports%20Mogul' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sports Mogul');
INSERT INTO store_developers (name, website_url) SELECT 'Sports Mogul Inc.', 'http://store.steampowered.com/search/?developer=Sports%20Mogul%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sports Mogul Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Spry Fox LLC', 'http://store.steampowered.com/search/?developer=Spry%20Fox%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spry Fox LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Spyn Doctor Games', 'http://store.steampowered.com/search/?developer=Spyn%20Doctor%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Spyn Doctor Games');
INSERT INTO store_developers (name, website_url) SELECT 'Squad', 'http://store.steampowered.com/search/?developer=Squad' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Squad');
INSERT INTO store_developers (name, website_url) SELECT 'SQUARE ENIX', 'http://store.steampowered.com/search/?developer=SQUARE%20ENIX' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SQUARE ENIX');
INSERT INTO store_developers (name, website_url) SELECT 'Squid In A Box Ltd', 'http://store.steampowered.com/search/?developer=Squid%20In%20A%20Box%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Squid In A Box Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Stainless Games', 'http://store.steampowered.com/search/?developer=Stainless%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stainless Games');
INSERT INTO store_developers (name, website_url) SELECT 'Stainless Games Ltd', 'http://store.steampowered.com/search/?developer=Stainless%20Games%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stainless Games Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Stainless Steel Studios', 'http://store.steampowered.com/search/?developer=Stainless%20Steel%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stainless Steel Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Stairway Games', 'http://store.steampowered.com/search/?developer=Stairway%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stairway Games');
INSERT INTO store_developers (name, website_url) SELECT 'Star Gem Inc.', 'http://store.steampowered.com/search/?developer=Star%20Gem%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Star Gem Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Starbreez Studios AB', 'http://store.steampowered.com/search/?developer=Starbreez%20Studios%20AB' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Starbreez Studios AB');
INSERT INTO store_developers (name, website_url) SELECT 'Starbreeze Studios AB', 'http://store.steampowered.com/search/?developer=Starbreeze%20Studios%20AB' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Starbreeze Studios AB');
INSERT INTO store_developers (name, website_url) SELECT 'Stardock Entertainment', 'http://store.steampowered.com/search/?developer=Stardock%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stardock Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'StarQuail Games', 'http://store.steampowered.com/search/?developer=StarQuail%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='StarQuail Games');
INSERT INTO store_developers (name, website_url) SELECT 'StarWraith 3D Games LLC', 'http://store.steampowered.com/search/?developer=StarWraith%203D%20Games%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='StarWraith 3D Games LLC');
INSERT INTO store_developers (name, website_url) SELECT 'State of Play Games', 'http://store.steampowered.com/search/?developer=State%20of%20Play%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='State of Play Games');
INSERT INTO store_developers (name, website_url) SELECT 'Steel Monkeys', 'http://store.steampowered.com/search/?developer=Steel%20Monkeys' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Steel Monkeys');
INSERT INTO store_developers (name, website_url) SELECT 'Stickman Studios', 'http://store.steampowered.com/search/?developer=Stickman%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stickman Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Stickmen Studios', 'http://store.steampowered.com/search/?developer=Stickmen%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stickmen Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Stoic', 'http://store.steampowered.com/search/?developer=Stoic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stoic');
INSERT INTO store_developers (name, website_url) SELECT 'Stone Blade Entertainment', 'http://store.steampowered.com/search/?developer=Stone%20Blade%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stone Blade Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Stormregion', 'http://store.steampowered.com/search/?developer=Stormregion' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stormregion');
INSERT INTO store_developers (name, website_url) SELECT 'Stout Games', 'http://store.steampowered.com/search/?developer=Stout%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stout Games');
INSERT INTO store_developers (name, website_url) SELECT 'Straandlooper', 'http://store.steampowered.com/search/?developer=Straandlooper' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Straandlooper');
INSERT INTO store_developers (name, website_url) SELECT 'Strange Loop Games', 'http://store.steampowered.com/search/?developer=Strange%20Loop%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Strange Loop Games');
INSERT INTO store_developers (name, website_url) SELECT 'Strategy First', 'http://store.steampowered.com/search/?developer=Strategy%20First' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Strategy First');
INSERT INTO store_developers (name, website_url) SELECT 'Strawdog Studios Ltd', 'http://store.steampowered.com/search/?developer=Strawdog%20Studios%20Ltd' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Strawdog Studios Ltd');
INSERT INTO store_developers (name, website_url) SELECT 'Streko Graphics', 'http://store.steampowered.com/search/?developer=Streko%20Graphics' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Streko Graphics');
INSERT INTO store_developers (name, website_url) SELECT 'Streum On Studio', 'http://store.steampowered.com/search/?developer=Streum%20On%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Streum On Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Studio Bean', 'http://store.steampowered.com/search/?developer=Studio%20Bean' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Studio Bean');
INSERT INTO store_developers (name, website_url) SELECT 'Studio Evil', 'http://store.steampowered.com/search/?developer=Studio%20Evil' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Studio Evil');
INSERT INTO store_developers (name, website_url) SELECT 'Studio Fizbin', 'http://store.steampowered.com/search/?developer=Studio%20Fizbin' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Studio Fizbin');
INSERT INTO store_developers (name, website_url) SELECT 'Studio Pixel', 'http://store.steampowered.com/search/?developer=Studio%20Pixel' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Studio Pixel');
INSERT INTO store_developers (name, website_url) SELECT 'Studio V5', 'http://store.steampowered.com/search/?developer=Studio%20V5' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Studio V5');
INSERT INTO store_developers (name, website_url) SELECT 'Studio X Labs', 'http://store.steampowered.com/search/?developer=Studio%20X%20Labs' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Studio X Labs');
INSERT INTO store_developers (name, website_url) SELECT 'Studio4', 'http://store.steampowered.com/search/?developer=Studio4' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Studio4');
INSERT INTO store_developers (name, website_url) SELECT 'Stunlock Studios', 'http://store.steampowered.com/search/?developer=Stunlock%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stunlock Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Stygian Software', 'http://store.steampowered.com/search/?developer=Stygian%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Stygian Software');
INSERT INTO store_developers (name, website_url) SELECT 'Subatomic Studios LLC', 'http://store.steampowered.com/search/?developer=Subatomic%20Studios%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Subatomic Studios LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Subset Games', 'http://store.steampowered.com/search/?developer=Subset%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Subset Games');
INSERT INTO store_developers (name, website_url) SELECT 'Subsoap', 'http://store.steampowered.com/search/?developer=Subsoap' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Subsoap');
INSERT INTO store_developers (name, website_url) SELECT 'Subterranean Games', 'http://store.steampowered.com/search/?developer=Subterranean%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Subterranean Games');
INSERT INTO store_developers (name, website_url) SELECT 'Sumo Digital', 'http://store.steampowered.com/search/?developer=Sumo%20Digital' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sumo Digital');
INSERT INTO store_developers (name, website_url) SELECT 'Sunflowers', 'http://store.steampowered.com/search/?developer=Sunflowers' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sunflowers');
INSERT INTO store_developers (name, website_url) SELECT 'Sunstorm Interactive, 3D Realms', 'http://store.steampowered.com/search/?developer=Sunstorm%20Interactive%2C%203D%20Realms' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sunstorm Interactive, 3D Realms');
INSERT INTO store_developers (name, website_url) SELECT 'Superbrothers', 'http://store.steampowered.com/search/?developer=Superbrothers' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Superbrothers');
INSERT INTO store_developers (name, website_url) SELECT 'Supergiant Games', 'http://store.steampowered.com/search/?developer=Supergiant%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Supergiant Games');
INSERT INTO store_developers (name, website_url) SELECT 'Supermassive Games', 'http://store.steampowered.com/search/?developer=Supermassive%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Supermassive Games');
INSERT INTO store_developers (name, website_url) SELECT 'SuperVillain Studios', 'http://store.steampowered.com/search/?developer=SuperVillain%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='SuperVillain Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Suspicious Developments', 'http://store.steampowered.com/search/?developer=Suspicious%20Developments' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Suspicious Developments');
INSERT INTO store_developers (name, website_url) SELECT 'Sven Co-Op Team', 'http://store.steampowered.com/search/?developer=Sven%20Co-Op%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Sven Co-Op Team');
INSERT INTO store_developers (name, website_url) SELECT 'Swing Swing Submarine', 'http://store.steampowered.com/search/?developer=Swing%20Swing%20Submarine' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Swing Swing Submarine');
INSERT INTO store_developers (name, website_url) SELECT 'Synergy Team', 'http://store.steampowered.com/search/?developer=Synergy%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Synergy Team');
INSERT INTO store_developers (name, website_url) SELECT 'Synetic', 'http://store.steampowered.com/search/?developer=Synetic' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Synetic');
INSERT INTO store_developers (name, website_url) SELECT 'System Prisma', 'http://store.steampowered.com/search/?developer=System%20Prisma' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='System Prisma');
INSERT INTO store_developers (name, website_url) SELECT 'Talawa Games', 'http://store.steampowered.com/search/?developer=Talawa%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Talawa Games');
INSERT INTO store_developers (name, website_url) SELECT 'Tale of Tales', 'http://store.steampowered.com/search/?developer=Tale%20of%20Tales' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tale of Tales');
INSERT INTO store_developers (name, website_url) SELECT 'Tale Worlds', 'http://store.steampowered.com/search/?developer=Tale%20Worlds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tale Worlds');
INSERT INTO store_developers (name, website_url) SELECT 'TaleWorlds', 'http://store.steampowered.com/search/?developer=TaleWorlds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TaleWorlds');
INSERT INTO store_developers (name, website_url) SELECT 'TAO', 'http://store.steampowered.com/search/?developer=TAO' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TAO');
INSERT INTO store_developers (name, website_url) SELECT 'Targem Games', 'http://store.steampowered.com/search/?developer=Targem%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Targem Games');
INSERT INTO store_developers (name, website_url) SELECT 'Tate Multimedia', 'http://store.steampowered.com/search/?developer=Tate%20Multimedia' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tate Multimedia');
INSERT INTO store_developers (name, website_url) SELECT 'Team 6 Studios', 'http://store.steampowered.com/search/?developer=Team%206%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team 6 Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Team Bondi', 'http://store.steampowered.com/search/?developer=Team%20Bondi' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team Bondi');
INSERT INTO store_developers (name, website_url) SELECT 'Team Chivalry', 'http://store.steampowered.com/search/?developer=Team%20Chivalry' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team Chivalry');
INSERT INTO store_developers (name, website_url) SELECT 'Team Lineage II', 'http://store.steampowered.com/search/?developer=Team%20Lineage%20II' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team Lineage II');
INSERT INTO store_developers (name, website_url) SELECT 'Team Meat', 'http://store.steampowered.com/search/?developer=Team%20Meat' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team Meat');
INSERT INTO store_developers (name, website_url) SELECT 'Team Psykskallar', 'http://store.steampowered.com/search/?developer=Team%20Psykskallar' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team Psykskallar');
INSERT INTO store_developers (name, website_url) SELECT 'Team17 Digital Ltd.', 'http://store.steampowered.com/search/?developer=Team17%20Digital%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team17 Digital Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Team17 Software Ltd.', 'http://store.steampowered.com/search/?developer=Team17%20Software%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team17 Software Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Team2Bit', 'http://store.steampowered.com/search/?developer=Team2Bit' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Team2Bit');
INSERT INTO store_developers (name, website_url) SELECT 'Techland', 'http://store.steampowered.com/search/?developer=Techland' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Techland');
INSERT INTO store_developers (name, website_url) SELECT 'Technetium Games', 'http://store.steampowered.com/search/?developer=Technetium%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Technetium Games');
INSERT INTO store_developers (name, website_url) SELECT 'TECMO KOEI GAMES', 'http://store.steampowered.com/search/?developer=TECMO%20KOEI%20GAMES' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TECMO KOEI GAMES');
INSERT INTO store_developers (name, website_url) SELECT 'Teknopants', 'http://store.steampowered.com/search/?developer=Teknopants' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Teknopants');
INSERT INTO store_developers (name, website_url) SELECT 'Telltale Games', 'http://store.steampowered.com/search/?developer=Telltale%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Telltale Games');
INSERT INTO store_developers (name, website_url) SELECT 'Tennen-sozai', 'http://store.steampowered.com/search/?developer=Tennen-sozai' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tennen-sozai');
INSERT INTO store_developers (name, website_url) SELECT 'Teotl Studios', 'http://store.steampowered.com/search/?developer=Teotl%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Teotl Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Tequila Works, S.L.', 'http://store.steampowered.com/search/?developer=Tequila%20Works%2C%20S.L.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tequila Works, S.L.');
INSERT INTO store_developers (name, website_url) SELECT 'Terminal Reality', 'http://store.steampowered.com/search/?developer=Terminal%20Reality' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Terminal Reality');
INSERT INTO store_developers (name, website_url) SELECT 'Terminal Reality, Inc.', 'http://store.steampowered.com/search/?developer=Terminal%20Reality%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Terminal Reality, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Terry Cavanagh', 'http://store.steampowered.com/search/?developer=Terry%20Cavanagh' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Terry Cavanagh');
INSERT INTO store_developers (name, website_url) SELECT 'Test3 Projects', 'http://store.steampowered.com/search/?developer=Test3%20Projects' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Test3 Projects');
INSERT INTO store_developers (name, website_url) SELECT 'The Battle Grounds Team', 'http://store.steampowered.com/search/?developer=The%20Battle%20Grounds%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Battle Grounds Team');
INSERT INTO store_developers (name, website_url) SELECT 'The Behemoth', 'http://store.steampowered.com/search/?developer=The%20Behemoth' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Behemoth');
INSERT INTO store_developers (name, website_url) SELECT 'The Binary Mill', 'http://store.steampowered.com/search/?developer=The%20Binary%20Mill' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Binary Mill');
INSERT INTO store_developers (name, website_url) SELECT 'The Chinese Room', 'http://store.steampowered.com/search/?developer=The%20Chinese%20Room' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Chinese Room');
INSERT INTO store_developers (name, website_url) SELECT 'The Collective', 'http://store.steampowered.com/search/?developer=The%20Collective' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Collective');
INSERT INTO store_developers (name, website_url) SELECT 'The Creative Assembly', 'http://store.steampowered.com/search/?developer=The%20Creative%20Assembly' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Creative Assembly');
INSERT INTO store_developers (name, website_url) SELECT 'The Farm 51', 'http://store.steampowered.com/search/?developer=The%20Farm%2051' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Farm 51');
INSERT INTO store_developers (name, website_url) SELECT 'The Foundry', 'http://store.steampowered.com/search/?developer=The%20Foundry' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Foundry');
INSERT INTO store_developers (name, website_url) SELECT 'The Fullbright Company', 'http://store.steampowered.com/search/?developer=The%20Fullbright%20Company' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Fullbright Company');
INSERT INTO store_developers (name, website_url) SELECT 'The Fun Pimps', 'http://store.steampowered.com/search/?developer=The%20Fun%20Pimps' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Fun Pimps');
INSERT INTO store_developers (name, website_url) SELECT 'The Men Who Wear Many Hats', 'http://store.steampowered.com/search/?developer=The%20Men%20Who%20Wear%20Many%20Hats' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Men Who Wear Many Hats');
INSERT INTO store_developers (name, website_url) SELECT 'The Odd Gentlemen', 'http://store.steampowered.com/search/?developer=The%20Odd%20Gentlemen' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Odd Gentlemen');
INSERT INTO store_developers (name, website_url) SELECT 'The Sims Studio', 'http://store.steampowered.com/search/?developer=The%20Sims%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Sims Studio');
INSERT INTO store_developers (name, website_url) SELECT 'The Specialists Team', 'http://store.steampowered.com/search/?developer=The%20Specialists%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Specialists Team');
INSERT INTO store_developers (name, website_url) SELECT 'The Story Mechanics', 'http://store.steampowered.com/search/?developer=The%20Story%20Mechanics' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Story Mechanics');
INSERT INTO store_developers (name, website_url) SELECT 'The Trenches Team', 'http://store.steampowered.com/search/?developer=The%20Trenches%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Trenches Team');
INSERT INTO store_developers (name, website_url) SELECT 'The Writer Zone', 'http://store.steampowered.com/search/?developer=The%20Writer%20Zone' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='The Writer Zone');
INSERT INTO store_developers (name, website_url) SELECT 'thechineseroom & Robert Briscoe', 'http://store.steampowered.com/search/?developer=thechineseroom%20%26%20Robert%20Briscoe' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='thechineseroom & Robert Briscoe');
INSERT INTO store_developers (name, website_url) SELECT 'Thinking Studios', 'http://store.steampowered.com/search/?developer=Thinking%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Thinking Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Thomson Interactive', 'http://store.steampowered.com/search/?developer=Thomson%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Thomson Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Threaks', 'http://store.steampowered.com/search/?developer=Threaks' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Threaks');
INSERT INTO store_developers (name, website_url) SELECT 'Three Donkeys LLC', 'http://store.steampowered.com/search/?developer=Three%20Donkeys%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Three Donkeys LLC');
INSERT INTO store_developers (name, website_url) SELECT 'Three Gates', 'http://store.steampowered.com/search/?developer=Three%20Gates' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Three Gates');
INSERT INTO store_developers (name, website_url) SELECT 'Three Rings', 'http://store.steampowered.com/search/?developer=Three%20Rings' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Three Rings');
INSERT INTO store_developers (name, website_url) SELECT 'Three Sprockets', 'http://store.steampowered.com/search/?developer=Three%20Sprockets' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Three Sprockets');
INSERT INTO store_developers (name, website_url) SELECT 'Tiger Style', 'http://store.steampowered.com/search/?developer=Tiger%20Style' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tiger Style');
INSERT INTO store_developers (name, website_url) SELECT 'TikGames', 'http://store.steampowered.com/search/?developer=TikGames' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TikGames');
INSERT INTO store_developers (name, website_url) SELECT 'Tilted Mill Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Tilted%20Mill%20Entertainment%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tilted Mill Entertainment, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Timegate', 'http://store.steampowered.com/search/?developer=Timegate' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Timegate');
INSERT INTO store_developers (name, website_url) SELECT 'TimeGate Studios', 'http://store.steampowered.com/search/?developer=TimeGate%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TimeGate Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Tindalos Interactive', 'http://store.steampowered.com/search/?developer=Tindalos%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tindalos Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'tinyBuild', 'http://store.steampowered.com/search/?developer=tinyBuild' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='tinyBuild');
INSERT INTO store_developers (name, website_url) SELECT 'TML Studios', 'http://store.steampowered.com/search/?developer=TML%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TML Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Tomkorp Computer Solutions Inc.', 'http://store.steampowered.com/search/?developer=Tomkorp%20Computer%20Solutions%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tomkorp Computer Solutions Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Tomorrow Corporation', 'http://store.steampowered.com/search/?developer=Tomorrow%20Corporation' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tomorrow Corporation');
INSERT INTO store_developers (name, website_url) SELECT 'ToonTRAXX Studios', 'http://store.steampowered.com/search/?developer=Toontraxx%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ToonTRAXX Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Topware', 'http://store.steampowered.com/search/?developer=Topware' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Topware');
INSERT INTO store_developers (name, website_url) SELECT 'Topware Interactive', 'http://store.steampowered.com/search/?developer=Topware%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Topware Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'TORaIKI', 'http://store.steampowered.com/search/?developer=TORaIKI' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TORaIKI');
INSERT INTO store_developers (name, website_url) SELECT 'Torn Banner Studios', 'http://store.steampowered.com/search/?developer=Torn%20Banner%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Torn Banner Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Torus Games', 'http://store.steampowered.com/search/?developer=Torus%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Torus Games');
INSERT INTO store_developers (name, website_url) SELECT 'Total Eclipse', 'http://store.steampowered.com/search/?developer=Total%20Eclipse' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Total Eclipse');
INSERT INTO store_developers (name, website_url) SELECT 'Totalize Media', 'http://store.steampowered.com/search/?developer=Totalize%20Media' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Totalize Media');
INSERT INTO store_developers (name, website_url) SELECT 'Totem Games', 'http://store.steampowered.com/search/?developer=Totem%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Totem Games');
INSERT INTO store_developers (name, website_url) SELECT 'Toxic Games', 'http://store.steampowered.com/search/?developer=Toxic%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Toxic Games');
INSERT INTO store_developers (name, website_url) SELECT 'Tragnarion Studios', 'http://store.steampowered.com/search/?developer=Tragnarion%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tragnarion Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Transmission Games', 'http://store.steampowered.com/search/?developer=Transmission%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Transmission Games');
INSERT INTO store_developers (name, website_url) SELECT 'Trapdoor Inc.', 'http://store.steampowered.com/search/?developer=Trapdoor%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trapdoor Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Trashmasters', 'http://store.steampowered.com/search/?developer=Trashmasters' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trashmasters');
INSERT INTO store_developers (name, website_url) SELECT 'Traveller''s Tales', 'http://store.steampowered.com/search/?developer=Traveller%27s%20Tales' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Traveller''s Tales');
INSERT INTO store_developers (name, website_url) SELECT 'Treexy', 'http://store.steampowered.com/search/?developer=Treexy' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Treexy');
INSERT INTO store_developers (name, website_url) SELECT 'Trendy Entertainment', 'http://store.steampowered.com/search/?developer=Trendy%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trendy Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Treyarch', 'http://store.steampowered.com/search/?developer=Treyarch' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Treyarch');
INSERT INTO store_developers (name, website_url) SELECT 'Tribute Games', 'http://store.steampowered.com/search/?developer=Tribute%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tribute Games');
INSERT INTO store_developers (name, website_url) SELECT 'Tribute Games Inc.', 'http://store.steampowered.com/search/?developer=Tribute%20Games%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tribute Games Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Trickstar Games', 'http://store.steampowered.com/search/?developer=Trickstar%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trickstar Games');
INSERT INTO store_developers (name, website_url) SELECT 'Trilobyte Games', 'http://store.steampowered.com/search/?developer=Trilobyte%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trilobyte Games');
INSERT INTO store_developers (name, website_url) SELECT 'Trine Studios', 'http://store.steampowered.com/search/?developer=Trine%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trine Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Trinoteam', 'http://store.steampowered.com/search/?developer=Trinoteam' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trinoteam');
INSERT INTO store_developers (name, website_url) SELECT 'Trion Worlds', 'http://store.steampowered.com/search/?developer=Trion%20Worlds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Trion Worlds');
INSERT INTO store_developers (name, website_url) SELECT 'Triple.B.Titles', 'http://store.steampowered.com/search/?developer=Triple.B.Titles' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Triple.B.Titles');
INSERT INTO store_developers (name, website_url) SELECT 'Tripwire Interactive', 'http://store.steampowered.com/search/?developer=Tripwire%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Tripwire Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Triumph Studios', 'http://store.steampowered.com/search/?developer=Triumph%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Triumph Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Troika Games', 'http://store.steampowered.com/search/?developer=Troika%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Troika Games');
INSERT INTO store_developers (name, website_url) SELECT 'Troxit Service', 'http://store.steampowered.com/search/?developer=Troxit%20Service' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Troxit Service');
INSERT INTO store_developers (name, website_url) SELECT 'TrueThought', 'http://store.steampowered.com/search/?developer=TrueThought' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TrueThought');
INSERT INTO store_developers (name, website_url) SELECT 'TT Games', 'http://store.steampowered.com/search/?developer=TT%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TT Games');
INSERT INTO store_developers (name, website_url) SELECT 'Turbine, Inc.', 'http://store.steampowered.com/search/?developer=Turbine%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Turbine, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'TURBO TAPE GAMES', 'http://store.steampowered.com/search/?developer=TURBO%20TAPE%20GAMES' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TURBO TAPE GAMES');
INSERT INTO store_developers (name, website_url) SELECT 'Turtle Cream', 'http://store.steampowered.com/search/?developer=Turtle%20Cream' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Turtle Cream');
INSERT INTO store_developers (name, website_url) SELECT 'TWELVE', 'http://store.steampowered.com/search/?developer=TWELVE' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='TWELVE');
INSERT INTO store_developers (name, website_url) SELECT 'Twisted Pixel Games', 'http://store.steampowered.com/search/?developer=Twisted%20Pixel%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Twisted Pixel Games');
INSERT INTO store_developers (name, website_url) SELECT 'Two Tribes', 'http://store.steampowered.com/search/?developer=Two%20Tribes' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Two Tribes');
INSERT INTO store_developers (name, website_url) SELECT 'Ty Taylor and Mario Castañeda', 'http://store.steampowered.com/search/?developer=Ty%20Taylor%20and%20Mario%20Casta%C3%B1eda' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ty Taylor and Mario Castañeda');
INSERT INTO store_developers (name, website_url) SELECT 'U.S. Army', 'http://store.steampowered.com/search/?developer=U.S.%20Army' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='U.S. Army');
INSERT INTO store_developers (name, website_url) SELECT 'Uber Entertainment', 'http://store.steampowered.com/search/?developer=Uber%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Uber Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'UBIart Montpellier', 'http://store.steampowered.com/search/?developer=UBIart%20Montpellier' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='UBIart Montpellier');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft', 'http://store.steampowered.com/search/?developer=Ubisoft' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft - San Francisco', 'http://store.steampowered.com/search/?developer=Ubisoft%20-%20San%20Francisco' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft - San Francisco');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Blue Byte Studio', 'http://store.steampowered.com/search/?developer=Ubisoft%20Blue%20Byte%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Blue Byte Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Bucharest Studio', 'http://store.steampowered.com/search/?developer=Ubisoft%20Bucharest%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Bucharest Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Bulgaria', 'http://store.steampowered.com/search/?developer=Ubisoft%20Bulgaria' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Bulgaria');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Montpellier', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montpellier' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Montpellier');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Montreal', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montreal' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Montreal');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Montreal, Massive Entertainment, and Ubisoft Shanghai', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montreal%2C%20Massive%20Entertainment%2C%20and%20Ubisoft%20Shanghai' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Montreal, Massive Entertainment, and Ubisoft Shanghai');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Montréal', 'http://store.steampowered.com/search/?developer=Ubisoft%20Montr%C3%A9al' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Montréal');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Paris', 'http://store.steampowered.com/search/?developer=Ubisoft%20Paris' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Paris');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Quebec', 'http://store.steampowered.com/search/?developer=Ubisoft%20Quebec' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Quebec');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Reflections', 'http://store.steampowered.com/search/?developer=Ubisoft%20Reflections' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Reflections');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Romania', 'http://store.steampowered.com/search/?developer=Ubisoft%20Romania' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Romania');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Shanghaï', 'http://store.steampowered.com/search/?developer=Ubisoft%20%20Shangha%C3%AF' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Shanghaï');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Sofia', 'http://store.steampowered.com/search/?developer=Ubisoft%20Sofia' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Sofia');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft Toronto', 'http://store.steampowered.com/search/?developer=Ubisoft%20Toronto' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft Toronto');
INSERT INTO store_developers (name, website_url) SELECT 'Ubisoft – San Francisco', 'http://store.steampowered.com/search/?developer=Ubisoft%20%E2%80%93%20San%20Francisco' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Ubisoft – San Francisco');
INSERT INTO store_developers (name, website_url) SELECT 'UIG', 'http://store.steampowered.com/search/?developer=UIG' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='UIG');
INSERT INTO store_developers (name, website_url) SELECT 'Umix', 'http://store.steampowered.com/search/?developer=Umix' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Umix');
INSERT INTO store_developers (name, website_url) SELECT 'Undead Labs', 'http://store.steampowered.com/search/?developer=Undead%20Labs' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Undead Labs');
INSERT INTO store_developers (name, website_url) SELECT 'Unicorn Games Studio', 'http://store.steampowered.com/search/?developer=Unicorn%20Games%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Unicorn Games Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Unigine Corp.', 'http://store.steampowered.com/search/?developer=Unigine%20Corp.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Unigine Corp.');
INSERT INTO store_developers (name, website_url) SELECT 'Unigine LLC.', 'http://store.steampowered.com/search/?developer=Unigine%20LLC.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Unigine LLC.');
INSERT INTO store_developers (name, website_url) SELECT 'United Front Games', 'http://store.steampowered.com/search/?developer=United%20Front%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='United Front Games');
INSERT INTO store_developers (name, website_url) SELECT 'United Independent Entertainment GmbH', 'http://store.steampowered.com/search/?developer=United%20Independent%20Entertainment%20GmbH' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='United Independent Entertainment GmbH');
INSERT INTO store_developers (name, website_url) SELECT 'United Soft Media', 'http://store.steampowered.com/search/?developer=United%20Soft%20Media' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='United Soft Media');
INSERT INTO store_developers (name, website_url) SELECT 'Unknown Worlds', 'http://store.steampowered.com/search/?developer=Unknown%20Worlds' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Unknown Worlds');
INSERT INTO store_developers (name, website_url) SELECT 'Unknown Worlds Entertainment', 'http://store.steampowered.com/search/?developer=Unknown%20Worlds%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Unknown Worlds Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Upper Byte Studio', 'http://store.steampowered.com/search/?developer=Upper%20Byte%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Upper Byte Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Valve', 'http://store.steampowered.com/search/?developer=Valve' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Valve');
INSERT INTO store_developers (name, website_url) SELECT 'Vampire Slayer', 'http://store.steampowered.com/search/?developer=Vampire%20Slayer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vampire Slayer');
INSERT INTO store_developers (name, website_url) SELECT 'Vanguard Games', 'http://store.steampowered.com/search/?developer=Vanguard%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vanguard Games');
INSERT INTO store_developers (name, website_url) SELECT 'Vblank Entertainment, Inc.', 'http://store.steampowered.com/search/?developer=Vblank%20Entertainment%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vblank Entertainment, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Vectorpark, Inc.', 'http://store.steampowered.com/search/?developer=Vectorpark%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vectorpark, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Vertigo Games BV', 'http://store.steampowered.com/search/?developer=Vertigo%20Games%20BV' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vertigo Games BV');
INSERT INTO store_developers (name, website_url) SELECT 'Vertigo Gaming', 'http://store.steampowered.com/search/?developer=Vertigo%20Gaming' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vertigo Gaming');
INSERT INTO store_developers (name, website_url) SELECT 'Vicious Cycle Software, Inc.', 'http://store.steampowered.com/search/?developer=Vicious%20Cycle%20Software%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vicious Cycle Software, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Vigil Games', 'http://store.steampowered.com/search/?developer=Vigil%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vigil Games');
INSERT INTO store_developers (name, website_url) SELECT 'Virtual Heroes', 'http://store.steampowered.com/search/?developer=Virtual%20Heroes' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Virtual Heroes');
INSERT INTO store_developers (name, website_url) SELECT 'Virtual Playground', 'http://store.steampowered.com/search/?developer=Virtual%20Playground' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Virtual Playground');
INSERT INTO store_developers (name, website_url) SELECT 'Virtual Prophecy Entertainment', 'http://store.steampowered.com/search/?developer=Virtual%20Prophecy%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Virtual Prophecy Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Virtual Railroads', 'http://store.steampowered.com/search/?developer=Virtual%20Railroads' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Virtual Railroads');
INSERT INTO store_developers (name, website_url) SELECT 'virtualRailroads', 'http://store.steampowered.com/search/?developer=virtualRailroads' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='virtualRailroads');
INSERT INTO store_developers (name, website_url) SELECT 'Virtuos', 'http://store.steampowered.com/search/?developer=Virtuos' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Virtuos');
INSERT INTO store_developers (name, website_url) SELECT 'VIS Interactive', 'http://store.steampowered.com/search/?developer=VIS%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='VIS Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Visceral Games', 'http://store.steampowered.com/search/?developer=Visceral%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Visceral Games');
INSERT INTO store_developers (name, website_url) SELECT 'Visual Concepts', 'http://store.steampowered.com/search/?developer=Visual%20Concepts' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Visual Concepts');
INSERT INTO store_developers (name, website_url) SELECT 'Visual Concepts Entertainment / 2K Sports', 'http://store.steampowered.com/search/?developer=Visual%20Concepts%20Entertainment%20%2F%202K%20Sports' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Visual Concepts Entertainment / 2K Sports');
INSERT INTO store_developers (name, website_url) SELECT 'Vitali Kirpu', 'http://store.steampowered.com/search/?developer=Vitali%20Kirpu' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vitali Kirpu');
INSERT INTO store_developers (name, website_url) SELECT 'Vivid Games', 'http://store.steampowered.com/search/?developer=Vivid%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vivid Games');
INSERT INTO store_developers (name, website_url) SELECT 'Vlambeer', 'http://store.steampowered.com/search/?developer=Vlambeer' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vlambeer');
INSERT INTO store_developers (name, website_url) SELECT 'Vogat Interactive', 'http://store.steampowered.com/search/?developer=Vogat%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vogat Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Vogster Entertainment', 'http://store.steampowered.com/search/?developer=Vogster%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Vogster Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Volition', 'http://store.steampowered.com/search/?developer=Volition' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Volition');
INSERT INTO store_developers (name, website_url) SELECT 'Volition, Inc.', 'http://store.steampowered.com/search/?developer=Volition%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Volition, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'VStep', 'http://store.steampowered.com/search/?developer=VStep' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='VStep');
INSERT INTO store_developers (name, website_url) SELECT 'W!Games', 'http://store.steampowered.com/search/?developer=W%21Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='W!Games');
INSERT INTO store_developers (name, website_url) SELECT 'Wadjet Eye Games', 'http://store.steampowered.com/search/?developer=Wadjet%20Eye%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wadjet Eye Games');
INSERT INTO store_developers (name, website_url) SELECT 'Wales Interactive', 'http://store.steampowered.com/search/?developer=Wales%20Interactive' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wales Interactive');
INSERT INTO store_developers (name, website_url) SELECT 'Wanako Games', 'http://store.steampowered.com/search/?developer=Wanako%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wanako Games');
INSERT INTO store_developers (name, website_url) SELECT 'Wargaming.net', 'http://store.steampowered.com/search/?developer=Wargaming.net' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wargaming.net');
INSERT INTO store_developers (name, website_url) SELECT 'Waterlily Games', 'http://store.steampowered.com/search/?developer=Waterlily%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Waterlily Games');
INSERT INTO store_developers (name, website_url) SELECT 'WayForward', 'http://store.steampowered.com/search/?developer=WayForward' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='WayForward');
INSERT INTO store_developers (name, website_url) SELECT 'WB Games Montreal', 'http://store.steampowered.com/search/?developer=WB%20Games%20Montreal' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='WB Games Montreal');
INSERT INTO store_developers (name, website_url) SELECT 'WEBZEN', 'http://store.steampowered.com/search/?developer=WEBZEN' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='WEBZEN');
INSERT INTO store_developers (name, website_url) SELECT 'While True Fork', 'http://store.steampowered.com/search/?developer=While%20True%20Fork' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='While True Fork');
INSERT INTO store_developers (name, website_url) SELECT 'White Birds Productions', 'http://store.steampowered.com/search/?developer=White%20Birds%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='White Birds Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Wideload Games', 'http://store.steampowered.com/search/?developer=Wideload%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wideload Games');
INSERT INTO store_developers (name, website_url) SELECT 'Wild Games Studio', 'http://store.steampowered.com/search/?developer=Wild%20Games%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wild Games Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Wild Shadow Studios', 'http://store.steampowered.com/search/?developer=Wild%20Shadow%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wild Shadow Studios');
INSERT INTO store_developers (name, website_url) SELECT 'WildTangent', 'http://store.steampowered.com/search/?developer=WildTangent' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='WildTangent');
INSERT INTO store_developers (name, website_url) SELECT 'Witch Beam', 'http://store.steampowered.com/search/?developer=Witch%20Beam' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Witch Beam');
INSERT INTO store_developers (name, website_url) SELECT 'Wizarbox', 'http://store.steampowered.com/search/?developer=Wizarbox' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wizarbox');
INSERT INTO store_developers (name, website_url) SELECT 'Wolfire', 'http://store.steampowered.com/search/?developer=Wolfire' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wolfire');
INSERT INTO store_developers (name, website_url) SELECT 'Wolfire Games', 'http://store.steampowered.com/search/?developer=Wolfire%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wolfire Games');
INSERT INTO store_developers (name, website_url) SELECT 'World Forge', 'http://www.world-forge.com/' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='World Forge');
INSERT INTO store_developers (name, website_url) SELECT 'Wormwood Studios', 'http://store.steampowered.com/search/?developer=Wormwood%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Wormwood Studios');
INSERT INTO store_developers (name, website_url) SELECT 'WXP Games, LLC', 'http://store.steampowered.com/search/?developer=WXP%20Games%2C%20LLC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='WXP Games, LLC');
INSERT INTO store_developers (name, website_url) SELECT 'X-Bow Software', 'http://store.steampowered.com/search/?developer=X-Bow%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='X-Bow Software');
INSERT INTO store_developers (name, website_url) SELECT 'X1 Software', 'http://store.steampowered.com/search/?developer=X1%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='X1 Software');
INSERT INTO store_developers (name, website_url) SELECT 'Xatrix Entertainment', 'http://store.steampowered.com/search/?developer=Xatrix%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Xatrix Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Xavi Canal, Ben Palgi', 'http://store.steampowered.com/search/?developer=Xavi%20Canal%2C%20Ben%20Palgi' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Xavi Canal, Ben Palgi');
INSERT INTO store_developers (name, website_url) SELECT 'Xendex', 'http://store.steampowered.com/search/?developer=Xendex' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Xendex');
INSERT INTO store_developers (name, website_url) SELECT 'Xibalba Studios', 'http://store.steampowered.com/search/?developer=Xibalba%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Xibalba Studios');
INSERT INTO store_developers (name, website_url) SELECT 'XII Games', 'http://store.steampowered.com/search/?developer=XII%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='XII Games');
INSERT INTO store_developers (name, website_url) SELECT 'XPEC', 'http://store.steampowered.com/search/?developer=XPEC' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='XPEC');
INSERT INTO store_developers (name, website_url) SELECT 'Xtal Sword', 'http://store.steampowered.com/search/?developer=Xtal%20Sword' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Xtal Sword');
INSERT INTO store_developers (name, website_url) SELECT 'XYLA Entertainment', 'http://store.steampowered.com/search/?developer=XYLA%20Entertainment' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='XYLA Entertainment');
INSERT INTO store_developers (name, website_url) SELECT 'Yager', 'http://store.steampowered.com/search/?developer=Yager' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Yager');
INSERT INTO store_developers (name, website_url) SELECT 'Yard Team', 'http://store.steampowered.com/search/?developer=Yard%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Yard Team');
INSERT INTO store_developers (name, website_url) SELECT 'YeaBoing', 'http://store.steampowered.com/search/?developer=YeaBoing' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='YeaBoing');
INSERT INTO store_developers (name, website_url) SELECT 'Yeti Trunk', 'http://store.steampowered.com/search/?developer=Yeti%20Trunk' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Yeti Trunk');
INSERT INTO store_developers (name, website_url) SELECT 'YouNeedABudget.com', 'http://store.steampowered.com/search/?developer=YouNeedABudget.com' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='YouNeedABudget.com');
INSERT INTO store_developers (name, website_url) SELECT 'Young Horses Inc', 'http://store.steampowered.com/search/?developer=Young%20Horses%20Inc' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Young Horses Inc');
INSERT INTO store_developers (name, website_url) SELECT 'YoYo Games Ltd.', 'http://store.steampowered.com/search/?developer=YoYo%20Games%20Ltd.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='YoYo Games Ltd.');
INSERT INTO store_developers (name, website_url) SELECT 'Yullaby', 'http://store.steampowered.com/search/?developer=Yullaby' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Yullaby');
INSERT INTO store_developers (name, website_url) SELECT 'Zachtronics', 'http://store.steampowered.com/search/?developer=Zachtronics' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zachtronics');
INSERT INTO store_developers (name, website_url) SELECT 'Zachtronics Industries', 'http://store.steampowered.com/search/?developer=Zachtronics%20Industries' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zachtronics Industries');
INSERT INTO store_developers (name, website_url) SELECT 'Zaratustra Productions', 'http://store.steampowered.com/search/?developer=Zaratustra%20Productions' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zaratustra Productions');
INSERT INTO store_developers (name, website_url) SELECT 'Zeal Game Studio', 'http://store.steampowered.com/search/?developer=Zeal%20Game%20Studio' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zeal Game Studio');
INSERT INTO store_developers (name, website_url) SELECT 'Zeal Game Studios', 'http://store.steampowered.com/search/?developer=Zeal%20Game%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zeal Game Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Zeboyd Games', 'http://store.steampowered.com/search/?developer=Zeboyd%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zeboyd Games');
INSERT INTO store_developers (name, website_url) SELECT 'Zemnott', 'http://store.steampowered.com/search/?developer=Zemnott' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zemnott');
INSERT INTO store_developers (name, website_url) SELECT 'Zen Studios', 'http://store.steampowered.com/search/?developer=Zen%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zen Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Zeolite Studios Inc.', 'http://store.steampowered.com/search/?developer=Zeolite%20Studios%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zeolite Studios Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Zeptolab UK Limited', 'http://store.steampowered.com/search/?developer=Zeptolab%20UK%20Limited' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zeptolab UK Limited');
INSERT INTO store_developers (name, website_url) SELECT 'Zero Point Software', 'http://store.steampowered.com/search/?developer=Zero%20Point%20Software' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zero Point Software');
INSERT INTO store_developers (name, website_url) SELECT 'Zero Sum Games', 'http://store.steampowered.com/search/?developer=Zero%20Sum%20Games' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zero Sum Games');
INSERT INTO store_developers (name, website_url) SELECT 'Zeroscale', 'http://store.steampowered.com/search/?developer=Zeroscale' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zeroscale');
INSERT INTO store_developers (name, website_url) SELECT 'Zoink!', 'http://store.steampowered.com/search/?developer=Zoink%21' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zoink!');
INSERT INTO store_developers (name, website_url) SELECT 'Zombie Cow Studios', 'http://store.steampowered.com/search/?developer=Zombie%20Cow%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zombie Cow Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Zombie Inc.', 'http://store.steampowered.com/search/?developer=Zombie%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zombie Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'Zombie Master Team', 'http://store.steampowered.com/search/?developer=Zombie%20Master%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zombie Master Team');
INSERT INTO store_developers (name, website_url) SELECT 'Zombie Panic Team', 'http://store.steampowered.com/search/?developer=Zombie%20Panic%20Team' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zombie Panic Team');
INSERT INTO store_developers (name, website_url) SELECT 'Zombie Studios', 'http://store.steampowered.com/search/?developer=Zombie%20Studios' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zombie Studios');
INSERT INTO store_developers (name, website_url) SELECT 'Zombie, Inc.', 'http://store.steampowered.com/search/?developer=Zombie%2C%20Inc.' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zombie, Inc.');
INSERT INTO store_developers (name, website_url) SELECT 'ZoopTEK', 'http://store.steampowered.com/search/?developer=ZoopTEK' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='ZoopTEK');
INSERT INTO store_developers (name, website_url) SELECT 'Zootfly', 'http://store.steampowered.com/search/?developer=Zootfly' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zootfly');
INSERT INTO store_developers (name, website_url) SELECT 'Zoë Mode', 'http://store.steampowered.com/search/?developer=Zo%C3%AB%20Mode' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zoë Mode');
INSERT INTO store_developers (name, website_url) SELECT 'Zynga', 'http://store.steampowered.com/search/?developer=Zynga' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM store_developers WHERE name='Zynga');
