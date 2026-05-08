<?php


if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/db.php';

$pageTitle = 'Finance Tools';
include __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h2><i class="fa fa-calculator text-success me-2"></i>Finance Tools</h2>
        <p class="text-muted mb-0">Plan your property investment with these free calculators</p>
    </div>
</div>

<div class="container py-4 pb-5">

    <!-- Tab Navigation -->
    <ul class="nav nav-tabs mb-0 border-bottom-0" id="financeTab">
        <li class="nav-item">
            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#emi">
                <i class="fa fa-percent me-2"></i>EMI Calculator
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#afford">
                <i class="fa fa-wallet me-2"></i>Affordability Checker
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#appr">
                <i class="fa fa-chart-line me-2"></i>Appreciation Estimator
            </button>
        </li>
    </ul>

    <div class="tab-content">

       
        <div class="tab-pane fade show active finance-tab-content" id="emi">
            <div class="row g-4">

                <!-- Inputs -->
                <div class="col-md-5">
                    <h5 class="mb-3">Loan Details</h5>

                    <div class="mb-3">
                        <label class="form-label">Property Price (₹)</label>
                        <input type="number" id="emiPrice" class="form-control"
                               value="5000000" oninput="calcEMI()">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Down Payment (₹)</label>
                        <input type="number" id="emiDown" class="form-control"
                               value="1000000" oninput="calcEMI()">
                        <small class="text-muted" id="downPct">20% of property price</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-flex justify-content-between">
                            Interest Rate (% per year)
                            <span class="badge bg-success" id="rateOut">8.5%</span>
                        </label>
                        <input type="range" id="emiRate" class="form-range"
                               min="5" max="20" value="8.5" step="0.1"
                               oninput="document.getElementById('rateOut').textContent=this.value+'%'; calcEMI()">
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-flex justify-content-between">
                            Loan Tenure
                            <span class="badge bg-success" id="tenureOut">20 Years</span>
                        </label>
                        <input type="range" id="emiTenure" class="form-range"
                               min="1" max="30" value="20" step="1"
                               oninput="document.getElementById('tenureOut').textContent=this.value+' Years'; calcEMI()">
                    </div>
                </div>

              
                <div class="col-md-7">
                    <h5 class="mb-3">Your Loan Breakdown</h5>

                    <div class="bg-success text-white rounded-4 p-4 text-center mb-4">
                        <div class="small opacity-75 mb-1">Monthly EMI</div>
                        <div class="display-5 fw-bold" id="emiResult">—</div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-3 text-center">
                                <div class="small text-muted">Loan Amount</div>
                                <div class="fw-bold fs-5 text-dark" id="loanAmount">—</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-3 text-center">
                                <div class="small text-muted">Total Interest</div>
                                <div class="fw-bold fs-5 text-danger" id="totalInterest">—</div>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="bg-light rounded-3 p-3 text-center">
                                <div class="small text-muted">Total Amount Payable</div>
                                <div class="fw-bold fs-4" id="totalPayable">—</div>
                            </div>
                        </div>
                    </div>

                  
                    <div>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span><span class="badge bg-success">Principal</span> <span id="barPrinPct">—</span></span>
                            <span><span class="badge bg-danger">Interest</span> <span id="barIntPct">—</span></span>
                        </div>
                        <div class="progress" style="height:16px;border-radius:8px">
                            <div id="barPrin" class="progress-bar bg-success" style="width:50%"></div>
                            <div id="barInt"  class="progress-bar bg-danger"  style="width:50%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="tab-pane fade finance-tab-content" id="afford">
            <div class="row g-4">

                <!-- Inputs -->
                <div class="col-md-5">
                    <h5 class="mb-3">Your Financial Details</h5>

                    <div class="mb-3">
                        <label class="form-label">Monthly Income (₹)</label>
                        <input type="number" id="affIncome" class="form-control"
                               value="80000" oninput="calcAfford()">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Existing Monthly EMIs (₹)</label>
                        <input type="number" id="affExisting" class="form-control"
                               value="0" oninput="calcAfford()">
                        <small class="text-muted">Car loan, personal loan etc.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Down Payment Available (₹)</label>
                        <input type="number" id="affDown" class="form-control"
                               value="500000" oninput="calcAfford()">
                    </div>
                    <div class="mb-3">
                        <label class="form-label d-flex justify-content-between">
                            Expected Interest Rate
                            <span class="badge bg-success" id="affRateOut">8.5%</span>
                        </label>
                        <input type="range" id="affRate" class="form-range"
                               min="5" max="18" value="8.5" step="0.1"
                               oninput="document.getElementById('affRateOut').textContent=this.value+'%'; calcAfford()">
                    </div>
                </div>

                
                <div class="col-md-7">
                    <h5 class="mb-3">What You Can Afford</h5>

                    <div class="bg-success text-white rounded-4 p-4 text-center mb-4">
                        <div class="small opacity-75 mb-1">Recommended Max Property Price</div>
                        <div class="display-5 fw-bold" id="affMaxPrice">—</div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-3 text-center">
                                <div class="small text-muted">Safe Monthly EMI</div>
                                <div class="fw-bold fs-5" id="affSafeEmi">—</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light rounded-3 p-3 text-center">
                                <div class="small text-muted">Loan Eligibility</div>
                                <div class="fw-bold fs-5" id="affLoanElig">—</div>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info" id="affNote">
                        Based on the 40% income rule: your safe EMI = 40% of income minus existing obligations.
                    </div>

                  
                    <div class="mb-2">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Income allocation</span>
                        </div>
                        <div class="progress" style="height:20px;border-radius:8px">
                            <div id="affBarEmi"  class="progress-bar bg-success" style="width:40%"
                                 title="Home EMI">EMI 40%</div>
                            <div id="affBarOld"  class="progress-bar bg-warning text-dark" style="width:0%"
                                 title="Existing EMIs"></div>
                            <div id="affBarRest" class="progress-bar bg-light text-muted border" style="width:60%"
                                 title="Remaining"></div>
                        </div>
                        <div class="d-flex gap-3 small text-muted mt-1">
                            <span><span class="badge bg-success">■</span> New EMI</span>
                            <span><span class="badge bg-warning">■</span> Existing EMIs</span>
                            <span><span class="badge bg-secondary">■</span> Remaining</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

       
        <div class="tab-pane fade finance-tab-content" id="appr">
            <div class="row g-4">

               
                <div class="col-md-5">
                    <h5 class="mb-3">Property Details</h5>

                    <div class="mb-3">
                        <label class="form-label">Current Property Price (₹)</label>
                        <input type="number" id="apprPrice" class="form-control"
                               value="5000000" oninput="calcAppr()">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">City</label>
                        <select id="apprCity" class="form-select" onchange="calcAppr()">
                            <option value="8">Chandigarh (8% avg. growth)</option>
                            <option value="10">Mumbai (10% avg. growth)</option>
                            <option value="9">Delhi NCR (9% avg. growth)</option>
                            <option value="7" selected>Ludhiana (7% avg. growth)</option>
                            <option value="7">Jalandhar (7% avg. growth)</option>
                            <option value="6">Patiala (6% avg. growth)</option>
                            <option value="9">Bangalore (9% avg. growth)</option>
                            <option value="8">Hyderabad (8% avg. growth)</option>
                            <option value="9">Pune (9% avg. growth)</option>
                        </select>
                        <small class="text-muted">Annual appreciation rate (estimated average)</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-flex justify-content-between">
                            Years Ahead
                            <span class="badge bg-success" id="apprYrOut">10 years</span>
                        </label>
                        <input type="range" id="apprYears" class="form-range"
                               min="1" max="25" value="10" step="1"
                               oninput="document.getElementById('apprYrOut').textContent=this.value+' years'; calcAppr()">
                    </div>
                </div>

             
                <div class="col-md-7">
                    <h5 class="mb-3">Projected Value</h5>

                    <div class="bg-success text-white rounded-4 p-4 text-center mb-4">
                        <div class="small opacity-75 mb-1">Estimated Value After <span id="apprYrLabel">10</span> Years</div>
                        <div class="display-5 fw-bold" id="apprFuture">—</div>
                        <div class="small opacity-75 mt-1">Total Gain: <span id="apprGain">—</span></div>
                    </div>

                   
                    <div class="table-responsive">
                        <table class="table table-sm table-hover" id="apprTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Year</th>
                                    <th>Estimated Value</th>
                                    <th>Total Gain</th>
                                    <th>Gain %</th>
                                </tr>
                            </thead>
                            <tbody id="apprBody"></tbody>
                        </table>
                    </div>

                    <div class="alert alert-warning small">
                        <i class="fa fa-triangle-exclamation me-1"></i>
                        <strong>Disclaimer:</strong> These are estimates based on historical averages.
                        Actual property values depend on market conditions, location, and other factors.
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>

function fmt(n) {
    if (n >= 10000000) return '₹' + (n/10000000).toFixed(2) + ' Cr';
    if (n >= 100000)   return '₹' + (n/100000).toFixed(1) + 'L';
    return '₹' + Math.round(n).toLocaleString('en-IN');
}


function calcEMI() {
    var price   = parseFloat(document.getElementById('emiPrice').value)   || 0;
    var down    = parseFloat(document.getElementById('emiDown').value)    || 0;
    var rateAnn = parseFloat(document.getElementById('emiRate').value)    || 0;
    var years   = parseInt(document.getElementById('emiTenure').value)    || 1;

    var loan = Math.max(price - down, 0);
    var r    = rateAnn / 12 / 100;
    var n    = years * 12;

    // Update down % label
    var pct = price > 0 ? Math.round(down / price * 100) : 0;
    document.getElementById('downPct').textContent = pct + '% of property price';

    if (loan === 0 || r === 0) {
        document.getElementById('emiResult').textContent = '—';
        return;
    }

    var emi      = loan * r * Math.pow(1+r, n) / (Math.pow(1+r, n) - 1);
    var total    = emi * n;
    var interest = total - loan;
    var prinPct  = Math.round(loan / total * 100);
    var intPct   = 100 - prinPct;

    document.getElementById('emiResult').textContent     = fmt(emi) + '/mo';
    document.getElementById('loanAmount').textContent    = fmt(loan);
    document.getElementById('totalInterest').textContent = fmt(interest);
    document.getElementById('totalPayable').textContent  = fmt(total);
    document.getElementById('barPrin').style.width       = prinPct + '%';
    document.getElementById('barInt').style.width        = intPct  + '%';
    document.getElementById('barPrinPct').textContent    = prinPct + '%';
    document.getElementById('barIntPct').textContent     = intPct  + '%';
}


function calcAfford() {
    var income   = parseFloat(document.getElementById('affIncome').value)   || 0;
    var existing = parseFloat(document.getElementById('affExisting').value) || 0;
    var downpay  = parseFloat(document.getElementById('affDown').value)     || 0;
    var rate     = parseFloat(document.getElementById('affRate').value)     || 8.5;

   
    var safeEmi  = Math.max(income * 0.4 - existing, 0);

    
    var r = rate / 12 / 100;
    var n = 20 * 12;
    var loanElig = safeEmi > 0 ? safeEmi * (Math.pow(1+r,n) - 1) / (r * Math.pow(1+r,n)) : 0;
    var maxPrice = loanElig + downpay;

    document.getElementById('affMaxPrice').textContent  = fmt(maxPrice);
    document.getElementById('affSafeEmi').textContent   = fmt(safeEmi) + '/mo';
    document.getElementById('affLoanElig').textContent  = fmt(loanElig);

   
    var emiPct      = income > 0 ? Math.min(Math.round(safeEmi    / income * 100), 100) : 40;
    var existingPct = income > 0 ? Math.min(Math.round(existing   / income * 100), 100) : 0;
    var restPct     = Math.max(100 - emiPct - existingPct, 0);

    document.getElementById('affBarEmi').style.width   = emiPct      + '%';
    document.getElementById('affBarOld').style.width   = existingPct + '%';
    document.getElementById('affBarRest').style.width  = restPct     + '%';
    document.getElementById('affBarEmi').textContent   = emiPct > 8  ? 'EMI ' + emiPct + '%' : '';

    var note = 'Your safe monthly EMI budget is <strong>' + fmt(safeEmi) + '</strong> '
             + '(40% of ₹' + income.toLocaleString('en-IN') + ' income'
             + (existing > 0 ? ' minus ₹' + existing.toLocaleString('en-IN') + ' existing EMIs' : '') + ').';
    document.getElementById('affNote').innerHTML = '<i class="fa fa-info-circle me-1"></i>' + note;
}


function calcAppr() {
    var base  = parseFloat(document.getElementById('apprPrice').value) || 0;
    var rate  = parseFloat(document.getElementById('apprCity').value)  / 100;
    var years = parseInt(document.getElementById('apprYears').value);

    document.getElementById('apprYrLabel').textContent = years;

    var futureVal = base * Math.pow(1 + rate, years);
    var totalGain = futureVal - base;

    document.getElementById('apprFuture').textContent = fmt(futureVal);
    document.getElementById('apprGain').textContent   = '+' + fmt(totalGain)
        + ' (' + Math.round((futureVal/base - 1) * 100) + '%)';

   
    var body  = document.getElementById('apprBody');
    body.innerHTML = '';

    
    var step = years <= 5 ? 1 : years <= 10 ? 2 : years <= 20 ? 5 : 5;
    for (var y = step; y <= years; y += step) {
        var val  = base * Math.pow(1 + rate, y);
        var gain = val - base;
        var pct  = Math.round((val/base - 1) * 100);
        var tr   = '<tr>'
                 + '<td>' + y + ' yr</td>'
                 + '<td class="fw-semibold text-success">' + fmt(val) + '</td>'
                 + '<td class="text-success">+' + fmt(gain) + '</td>'
                 + '<td><span class="badge bg-success">+' + pct + '%</span></td>'
                 + '</tr>';
        body.innerHTML += tr;
    }
    
    if (years % step !== 0) {
        var val  = futureVal;
        var gain = totalGain;
        var pct  = Math.round((val/base - 1) * 100);
        body.innerHTML += '<tr class="table-success">'
                        + '<td><strong>' + years + ' yr</strong></td>'
                        + '<td class="fw-bold text-success">' + fmt(val) + '</td>'
                        + '<td class="text-success">+' + fmt(gain) + '</td>'
                        + '<td><span class="badge bg-success">+' + pct + '%</span></td>'
                        + '</tr>';
    }
}


calcEMI();
calcAfford();
calcAppr();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
