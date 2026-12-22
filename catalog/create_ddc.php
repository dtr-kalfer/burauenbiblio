<?php
/* This file is part of a copyrighted work; it is distributed with NO WARRANTY.
 * See the file COPYRIGHT.html for more details. --F.Tumulak
 */
require_once("../shared/common.php");
$tab = "admin/analytics";
$nav = "create_ddc";

require_once(REL(__FILE__, "../shared/logincheck.php"));
Page::header(array('nav'=>$tab.'/'.$nav, 'title'=>''));
?>
<script src="https://cdn.jsdelivr.net/npm/htmx.org@2.0.11/dist/htmx.min.js" integrity="sha384-2OatzQy1H+Zd/IIrjr1TcuDGqLXeHhbooAyJY1KdQMKnr4LZ22k31GBLdYKHmVjg" crossorigin="anonymous"></script>
<style>
    .form-container-createddc {
        width: 500px;
    }

    form {
      text-align: center;
    }

    p,input,button {
      margin: 10px;
    }

    .download_list {
      text-align: center;
      padding: 5px;
      a {
          border: 1px solid black;
          padding: 5px;

      }
    }

    .download_list a:hover {
      background-color: #ddd;
    }
</style>
<section class="form-container-createddc">
    <section class="create-ddc">
      <h2>📚 Create DDC Table</h2>
      <div style="text-align: center;"><img src="../images/sample_portion_ddc_chart.webp" /></div>
      <p><?= T("This tool allows creation of DDC table..") ?>
      </p>

      <ul>
        <li><?= T("Identify which classes or discipline..") ?></li>
        <li><?= T("Spot underrepresented categories..") ?></li>
        <li><?= T("Make data-informed decision..") ?></li>
        <li><?= T("Demonstrate the diversity..") ?></li>
        <li><?= T("Saves time compared to manual catalog analysis.") ?></li>
      </ul>

      <p><?= T("The table generated will create a graph..") ?>        
      </p>
    </section>

    <form id="createddc-form"
          hx-target="#result"
          hx-swap="innerHTML"
          autocomplete="off">
        <button type="submit"><?= T("Create DDC Table + Process Level..") ?></button>
    </form>

    <form id="createddc-form2"
          hx-target="#result"
          hx-swap="innerHTML"
          autocomplete="off">
        <button type="submit"><?= T("Process Level II..") ?></button>
    </form>

    <form id="createddc-form3"
          hx-target="#result"
          hx-swap="innerHTML"
          autocomplete="off">
        <button type="submit"><?= T("Process Level III..") ?></button>
    </form>

    <p><?= T("Please click the three..") ?>     
    </p>

    <p class="download_list"><a href="./ddc_export.php?format=json"><?= T("Download Complete DDC1,2,3 List (.json)") ?></a></p>
    <p class="download_list"><a href="./ddc_export.php?format=csv"><?= T("Download Complete DDC1,2,3 List (.csv)") ?></a></p>

    <div id="result"></div>

</section>
<script>
document.getElementById('createddc-form').addEventListener('submit', function(e) {
    e.preventDefault(); // stop default HTMX behavior

    const form = e.target;


    // Optional: show processing message immediately
    document.getElementById("result").innerHTML = "⏳ Processing create table + Level I Main Class Mapping...";

    // Wait 500ms before submitting
    form.querySelector("button").disabled = true;
    setTimeout(() => {
        htmx.ajax('POST', 'createddc_process.php', {
            target: '#result',
            swap: 'innerHTML',

        });
        form.querySelector("button").disabled = false;
    }, 3000);
});

document.getElementById('createddc-form2').addEventListener('submit', function(e) {
    e.preventDefault(); // stop default HTMX behavior

    const form = e.target;


    // Optional: show processing message immediately
    document.getElementById("result").innerHTML = "⏳ Processing DDC Level II Division Class Mapping...";

    // Wait 500ms before submitting
    form.querySelector("button").disabled = true;
    setTimeout(() => {
        htmx.ajax('POST', 'createddc_process_div.php', {
            target: '#result',
            swap: 'innerHTML',

        });
        form.querySelector("button").disabled = false;
    }, 3000);
});

document.getElementById('createddc-form3').addEventListener('submit', function(e) {
    e.preventDefault(); // stop default HTMX behavior

    const form = e.target;


    // Optional: show processing message immediately
    document.getElementById("result").innerHTML = "⏳ Processing DDC Level III Topic Class Mapping...";

    // Wait 500ms before submitting
    form.querySelector("button").disabled = true;
    setTimeout(() => {
        htmx.ajax('POST', 'createddc_process_adv.php', {
            target: '#result',
            swap: 'innerHTML',

        });
        form.querySelector("button").disabled = false;
    }, 3000);
});
</script>
<p>Export DDC Level 1 vs. Total Titles and Volumes within 5 year <br> and 10 Year Copyrighted Span (from generated process levels)</p>
<p class='download_list'><a href='./ddc_summary_export.php'>Download DDC Summary Report (.csv)</a></p>

