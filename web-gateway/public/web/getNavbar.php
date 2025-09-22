<?php

class Navbar
{

    private $page;

    public function __construct($page = 'ds')
    {
        $this->page = $page;
    }

    public function getNavbar()
    {
        $_res = '<li class="nav-item"><a href="https://www.deachsword.ga/" aria-current="page" class="nav-link">首頁</a></li>
        <li class="nav-item"><a href="https://www.deachsword.ga/blog" class="nav-link">部落格</a></li>
        <li class="nav-item"><a href="https://www.deachsword.ga/database" class="nav-link">資料庫</a></li>
        <li class="nav-item"><a target="_blank" href="https://www.facebook.com/DeachSword.tw/" class="nav-link">粉絲頁</a></li>
        <li class="nav-item"><a href="https://www.deachsword.ga/tools" class="nav-link">工具</a></li>
        <li class="nav-item"><a href="https://www.deachsword.ga/about.html" class="nav-link">關於</a></li>';
        switch ($this->page) {
            case 'SINoALICE':
                $_res = '<li class="nav-item"><a href="https://www.deachsword.ga/database/sinoalice/" aria-current="page" class="nav-link">首頁</a></li>
                <li class="nav-item"><a href="cardList.php" class="nav-link">卡片</a></li>
                <li class="nav-item"><a href="characterList.php" class="nav-link">職業</a></li>
                <li class="nav-item"><a href="eventList.php" class="nav-link">活動</a></li>
                <li class="nav-item"><a href="questmaps.php" class="nav-link">物語</a></li>
                <li class="nav-item"><a href="gachaList.php" class="nav-link">轉蛋</a></li>
                <li class="nav-item"><a href="guildEventRanking.php" class="nav-link">大競技場</a></li>
                <li class="nav-item"><a href="medaTrade.php" class="nav-link">勳章兌換所</a></li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">其他</a>
                    <ul class="dropdown-menu">
                        <li class="dropdown-item">
                            <a href="https://voter.deachsword.ga/sinoalice">人氣角色投票</a>
                        </li>
                        <li class="dropdown-item">
                            <a href="https://voter.deachsword.ga/sinoalice_2019_dod3">DOD3聯動角色人氣投票</a>
                        </li>
                    </ul>
                </li>';
                break;
        }
        return $_res;
    }
}
