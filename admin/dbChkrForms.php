<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details.
 */

        require_once("../shared/common.php");

        // Security fix: $tab came straight from the request, so ?tab=anything
        // skipped logincheck.php's admin role check.  Whitelist the only two
        // values this page uses ("admin" for the manual checker, "auto" for the
        // post-upgrade redirect from common.php). --F.Tumulak
        $tab = strToLower($_REQUEST['tab'] ?? '');
        if ($tab !== 'auto') {
                $tab = "admin";
        }
        if($tab == 'admin') {
                $title = T("Check Database Integrity");
        } else if ($tab == 'auto'){
                $title = T("Updating Database");
        }

        $nav = "dbChkr";
        require_once(REL(__FILE__, "../shared/logincheck.php"));

        Page::header(array('nav'=>$tab.'/'.$nav, 'title'=>''));
?>
    <h3 id="listHdr"><?php echo T("Check Database Integrity"); ?></h3>
    <input id="tab" type="hidden" value="<?php echo "$tab"; ?>" />
    <input id="rtnTo" type="hidden" value="<?php echo (isset($_REQUEST['rtnTo']) && $_REQUEST['rtnTo']); ?>" />

    <div id="editDiv">
        <fieldset id="entry">
            <form>
                <p><?php echo T("integrityMsg");?></p>
                <input type="button" id="chkNowBtn" value="<?php echo T("Check Now"); ?>" />
            </form>
        </fieldset>
    </div>

    <div id="plsWait"><img src="../images/please_wait.gif" /></div>

    <div id="rsltDiv">
           <fieldset id="errList">
                    <ul id="rslts"></ul>
                <form>
                        <input type="button" id="chkAgnBtn" value="<?php echo T("Recheck"); ?>" />
                        <input type="hidden" id="dummy" />
                        <input type="button" id="fixBtn" value="<?php echo T("Try to Fix Errors"); ?>" />
                </form>
           </fieldset>
    </div>

<?php
    require_once(REL(__FILE__,'../shared/footer.php'));

        require_once(REL(__FILE__, "../admin/dbChkrJs.php"));
?>
</body>
</html>