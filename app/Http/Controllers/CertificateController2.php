<?php

namespace App\Http\Controllers;

use App\Models\FinalBrief;
use App\Models\Company;
use Illuminate\Http\Request;

class CertificateController extends Controller
{
    public function generate($finalBriefId)
    {
        try {
            $finalBrief = FinalBrief::with('company')->findOrFail($finalBriefId);
            
            // Calculate totals from asset cost centres
            $totalLocal = 0;
            $totalForeign = 0;
            $total = 0;
            
            $buildingLocal = 0;
            $buildingForeign = 0;
            $machineLocal = 0;
            $machineForeign = 0;
            $installationLocal = 0;
            $installationForeign = 0;
            $vehicleLocal = 0;
            $vehicleForeign = 0;
            
            // Assuming you have categories in your asset cost centres
            foreach ($finalBrief->assetCostCentres as $centre) {
                if ($centre->category === 'building') {
                    $buildingLocal += $centre->localContentValue;
                    $buildingForeign += $centre->foreignContentValue;
                } elseif ($centre->category === 'machine') {
                    $machineLocal += $centre->localContentValue;
                    $machineForeign += $centre->foreignContentValue;
                } elseif ($centre->category === 'installation') {
                    $installationLocal += $centre->localContentValue;
                    $installationForeign += $centre->foreignContentValue;
                } elseif ($centre->category === 'vehicle') {
                    $vehicleLocal += $centre->localContentValue;
                    $vehicleForeign += $centre->foreignContentValue;
                }
                
                $totalLocal += $centre->localContentValue;
                $totalForeign += $centre->foreignContentValue;
                $total += $centre->total;
            }
            
            // Calculate previous investment (sum of all previous briefs for this company)
            $previousInvestment = FinalBrief::where('companyId', $finalBrief->companyId)
                ->where('yearOfClaim', '<', $finalBrief->yearOfClaim)
                ->sum('amountRecommended');
            
            $totalInvestments = $previousInvestment + $finalBrief->amountRecommended;
            
            $certificateData = [
                'yearOfClaim' => $finalBrief->yearOfClaim,
                'formType' => $finalBrief->formType ?? 'Form II',
                'certificateId' => $finalBrief->certificateId ?? 'C.' . rand(100000, 999999) . '-' . rand(10000, 99999) . '.' . rand(10, 99),
                'dateOfIssue' => now()->format('Y-m-d'),
                'companyName' => $finalBrief->company->companyName,
                'companyAddress' => $finalBrief->company->companyAddress . ', ' . 
                                   $finalBrief->company->companyCity . ', ' . 
                                   $finalBrief->company->state . ' STATE.',
                'buildingAndSiteDevelopment' => [
                    'local' => $buildingLocal,
                    'foreign' => $buildingForeign,
                    'total' => $buildingLocal + $buildingForeign,
                ],
                'productionMachines' => [
                    'local' => $machineLocal,
                    'foreign' => $machineForeign,
                    'total' => $machineLocal + $machineForeign,
                ],
                'installation' => [
                    'local' => $installationLocal,
                    'foreign' => $installationForeign,
                    'total' => $installationLocal + $installationForeign,
                ],
                'vehicles' => [
                    'local' => $vehicleLocal,
                    'foreign' => $vehicleForeign,
                    'total' => $vehicleLocal + $vehicleForeign,
                ],
                'nigerianEquity' => $finalBrief->nigerianEquity ?? '100%',
                'foreignEquity' => $finalBrief->foreignEquity ?? '3 - 54 - 55',
                'localLoans' => $finalBrief->localLoans ?? '3 - 54 - 55',
                'foreignLoans' => $finalBrief->foreignLoans ?? '3 - 54 - 55',
                'previousInvestment' => $finalBrief->previousInvestment ?? '2024',
                'previousInvestmentValue' => $previousInvestment,
                'totalInvestmentsToDate' => $totalInvestments,
                'officerName' => $finalBrief->officerName ?? auth()->user()->name,
                'officerTitle' => $finalBrief->officerDesignation ?? 'Director, Industrial Inspectorate',
            ];
            
            return response()->json($certificateData);
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to generate certificate',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}